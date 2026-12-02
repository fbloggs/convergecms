<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Resources\MediaAssets\Pages\ManageMediaAssets;
use App\Models\MediaAsset;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileNameNotAllowed;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        Storage::fake('tmp-for-tests'); // Livewire's temp-upload disk under test
    }

    protected function user(UserRole $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    /** A real, decodable GIF with a PHP payload appended — a classic polyglot. */
    protected function polyglot(string $clientName): UploadedFile
    {
        $img = imagecreatetruecolor(4, 4);
        ob_start();
        imagegif($img);
        $gif = ob_get_clean();

        return UploadedFile::fake()->createWithContent($clientName, $gif.'<?php system($_GET["c"]); ?>');
    }

    protected function svg(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'logo.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(document.cookie)</script></svg>',
        );
    }

    // ── Access control ───────────────────────────────────────────────────────

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin/media')->assertRedirect('/admin/login');
    }

    public function test_admin_and_editor_can_open_the_media_library(): void
    {
        $this->actingAs($this->user(UserRole::SiteAdmin))->get('/admin/media')->assertOk();
        $this->actingAs($this->user(UserRole::ContentEditor))->get('/admin/media')->assertOk();
    }

    public function test_editor_can_upload_but_only_admin_can_delete(): void
    {
        $asset = MediaAsset::create(['title' => 'Hall']);

        $this->actingAs($this->user(UserRole::ContentEditor));
        Livewire::test(ManageMediaAssets::class)
            ->assertActionVisible(CreateAction::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($asset));

        $this->actingAs($this->user(UserRole::SiteAdmin));
        Livewire::test(ManageMediaAssets::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($asset));
        $this->assertModelMissing($asset);
    }

    // ── Uploads ──────────────────────────────────────────────────────────────

    public function test_image_upload_is_stored_under_a_random_name_with_a_thumbnail(): void
    {
        $this->actingAs($editor = $this->user(UserRole::ContentEditor));

        Livewire::test(ManageMediaAssets::class)
            ->callAction(CreateAction::class, data: [
                'title' => 'Chapel',
                'alt_text' => 'The chapel at dusk',
                'file' => UploadedFile::fake()->image('My Chapel Photo.jpg', 800, 600),
            ])
            ->assertHasNoFormErrors();

        $asset = MediaAsset::firstWhere('title', 'Chapel');
        $media = $asset->file();

        $this->assertSame($editor->id, $asset->uploaded_by);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{40}\.jpg$/', $media->file_name);
        $this->assertSame('public', $media->disk);
        Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
        Storage::disk('public')->assertExists($media->getPathRelativeToRoot('thumb'));
    }

    public function test_svg_is_rejected(): void
    {
        $this->actingAs($this->user(UserRole::SiteAdmin));

        Livewire::test(ManageMediaAssets::class)
            ->callAction(CreateAction::class, data: ['title' => 'Logo', 'file' => $this->svg()])
            ->assertHasFormErrors(['file']);

        $this->assertDatabaseCount('media_assets', 0);
        $this->assertDatabaseCount('media', 0);
    }

    public function test_php_polyglot_named_dot_php_never_lands_with_a_php_extension(): void
    {
        $this->actingAs($this->user(UserRole::SiteAdmin));

        foreach (['shell.php', 'shell.php.gif', 'shell.phtml', 'shell.PhP5'] as $name) {
            Livewire::test(ManageMediaAssets::class)
                ->callAction(CreateAction::class, data: ['title' => $name, 'file' => $this->polyglot($name)]);
        }

        foreach (Storage::disk('public')->allFiles() as $path) {
            $this->assertDoesNotMatchRegularExpression('/\.(php\d?|phtml|pht|phar)(\.|$)/i', $path, "Dangerous file written: $path");
        }

        // Names ending in a PHP extension are refused outright by Laravel's
        // mimetypes rule. "shell.php.gif" really is a GIF so it is accepted,
        // but stored under a random name with an extension from its content.
        $this->assertSame(['shell.php.gif'], MediaAsset::pluck('title')->all());
        MediaAsset::all()->each(fn (MediaAsset $a) => $this->assertStringEndsWith('.gif', $a->file()->file_name));
    }

    public function test_spatie_itself_refuses_dangerous_names_and_types_outside_filament(): void
    {
        $asset = MediaAsset::create(['title' => 'Direct']);

        $this->assertThrows(
            fn () => $asset->addMedia($this->polyglot('x.png'))->usingFileName('x.php.png')->toMediaCollection('file'),
            FileNameNotAllowed::class,
        );

        $this->assertThrows(
            fn () => $asset->addMedia($this->svg())->toMediaCollection('file'),
            FileUnacceptableForCollection::class,
        );
    }

    // ── Livewire temporary-upload endpoint ───────────────────────────────────

    public function test_temporary_upload_endpoint_requires_a_cms_login_even_with_a_valid_signature(): void
    {
        $url = app(GenerateSignedUploadUrl::class)->forLocal();
        $file = UploadedFile::fake()->image('a.jpg');

        // Anyone can obtain a signed URL from the login page's Livewire component.
        $this->post($url, ['files' => [$file]])->assertForbidden();

        $this->actingAs($this->user(UserRole::ContentEditor))
            ->post($url, ['files' => [$file]])
            ->assertOk();
    }

    /**
     * A 40×20 JPEG carrying EXIF: Orientation 6 ("rotate 90° clockwise to
     * view") and a GPS block, like a phone photo.
     */
    protected function jpegWithExif(): UploadedFile
    {
        $img = imagecreatetruecolor(40, 20);
        ob_start();
        imagejpeg($img);
        $jpeg = ob_get_clean();

        $tiff = "II*\0".pack('V', 8)
            .pack('v', 2)                                       // IFD0: 2 entries
            .pack('vvVvv', 0x0112, 3, 1, 6, 0)                  //   Orientation = 6
            .pack('vvVV', 0x8825, 4, 1, 38)                     //   GPS IFD at offset 38
            .pack('V', 0)
            .pack('v', 1)                                       // GPS IFD: 1 entry
            .pack('vvV', 0x0001, 2, 2)."N\0\0\0"                //   GPSLatitudeRef = "N"
            .pack('V', 0);
        $app1 = "Exif\0\0".$tiff;
        $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($app1) + 2).$app1.substr($jpeg, 2);

        return UploadedFile::fake()->createWithContent('phone.jpg', $jpeg);
    }

    protected function uploadToTempEndpoint(UploadedFile $file): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->user(UserRole::ContentEditor))
            ->postJson(app(GenerateSignedUploadUrl::class)->forLocal(), ['files' => [$file]]);
    }

    protected function storedTempFile(): string
    {
        // Livewire writes the upload plus a ".json" metadata sidecar.
        $files = array_values(array_filter(
            Storage::disk('tmp-for-tests')->allFiles(),
            fn (string $f) => ! str_ends_with($f, '.json'),
        ));
        $this->assertCount(1, $files);

        return Storage::disk('tmp-for-tests')->path($files[0]);
    }

    public function test_exif_and_gps_are_stripped_and_orientation_is_applied(): void
    {
        $file = $this->jpegWithExif();
        $exif = exif_read_data($file->getRealPath());
        $this->assertSame('N', $exif['GPSLatitudeRef'], 'fixture should carry GPS');

        $this->uploadToTempEndpoint($file)->assertOk();

        $stored = $this->storedTempFile();
        $after = @exif_read_data($stored) ?: [];
        $this->assertArrayNotHasKey('GPSLatitudeRef', $after);
        $this->assertArrayNotHasKey('Orientation', $after);
        $this->assertStringNotContainsString("Exif\0\0", file_get_contents($stored));

        // The orientation was baked into the pixels: 40×20 is now 20×40.
        [$w, $h] = getimagesize($stored);
        $this->assertSame([20, 40], [$w, $h]);
    }

    public function test_payload_hidden_in_an_image_is_destroyed(): void
    {
        $this->uploadToTempEndpoint($this->polyglot('innocent.gif'))->assertOk();

        $this->assertStringNotContainsString('<?php', file_get_contents($this->storedTempFile()));
    }

    public function test_png_transparency_survives_sanitizing(): void
    {
        $img = imagecreatetruecolor(4, 4);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        ob_start();
        imagepng($img);

        $this->uploadToTempEndpoint(UploadedFile::fake()->createWithContent('t.png', ob_get_clean()))->assertOk();

        $out = imagecreatefrompng($this->storedTempFile());
        $this->assertSame(127, imagecolorsforindex($out, imagecolorat($out, 0, 0))['alpha']);
    }

    public function test_decompression_bomb_is_refused_before_decoding(): void
    {
        // A PNG header claiming 20000×20000 px (400 MP) — decoding it would need ~2 GB.
        $ihdr = 'IHDR'.pack('NNCCCCC', 20000, 20000, 8, 2, 0, 0, 0);
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).$ihdr.pack('N', crc32($ihdr));

        $this->uploadToTempEndpoint(UploadedFile::fake()->createWithContent('bomb.png', $png))
            ->assertUnprocessable()
            ->assertJsonPath('errors.files.0', 'The image is too large (maximum 40 megapixels).');

        $this->assertSame([], Storage::disk('tmp-for-tests')->allFiles());
    }

    public function test_temporary_upload_endpoint_rejects_non_images(): void
    {
        $url = app(GenerateSignedUploadUrl::class)->forLocal();

        $this->actingAs($this->user(UserRole::SiteAdmin))
            ->postJson($url, ['files' => [UploadedFile::fake()->createWithContent('x.php', '<?php phpinfo();')]])
            ->assertUnprocessable();

        $this->postJson($url, ['files' => [$this->svg()]])->assertUnprocessable();
    }
}
