<?php

namespace Tests\Feature\Admin;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\UserRole;
use App\Exceptions\MediaInUseException;
use App\Filament\Forms\MediaPicker;
use App\Filament\Resources\MediaAssets\Pages\ManageMediaAssets;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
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

    // ── Page sections ↔ Media Library ────────────────────────────────────────

    protected function asset(string $title = 'Chapel', ?string $alt = null): MediaAsset
    {
        $asset = MediaAsset::create(['title' => $title, 'alt_text' => $alt]);
        $asset->addMedia(UploadedFile::fake()->image('chapel.jpg', 40, 30))->toMediaCollection('file', 'public');

        return $asset;
    }

    protected function sectionsPage(array $sections, string $title = 'Welcome'): Page
    {
        return Page::create([
            'title' => $title, 'status' => PageStatus::Published, 'is_homepage' => true,
            'template' => PageTemplate::Sections, 'sections' => $sections,
        ]);
    }

    public function test_editor_picks_a_library_image_for_a_section_and_it_renders_with_library_alt_text(): void
    {
        $asset = $this->asset('Chapel', alt: 'Our chapel at dusk');
        $page = $this->sectionsPage([['type' => 'image_text', 'data' => ['heading' => 'Who are we?', 'image_position' => 'left']]]);

        $this->actingAs($this->user(UserRole::ContentEditor));
        $lw = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $key = array_key_first($lw->get('data.sections'));

        $lw->fillForm(["sections.{$key}.data.image_id" => $asset->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($asset->id, (int) $page->fresh()->sections[0]['data']['image_id']);

        $this->get('/')->assertOk()
            ->assertSee($asset->url(), false)
            ->assertSee('alt="Our chapel at dusk"', false);
    }

    public function test_section_image_must_exist_in_the_library(): void
    {
        $page = $this->sectionsPage([['type' => 'hero', 'data' => ['heading' => 'Hi']]]);

        $this->actingAs($this->user(UserRole::SiteAdmin));
        $lw = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $key = array_key_first($lw->get('data.sections'));

        $lw->fillForm(["sections.{$key}.data.background_image_id" => 99999])
            ->call('save')
            ->assertHasFormErrors(["sections.{$key}.data.background_image_id"]);
    }

    public function test_picker_uploads_a_new_image_into_the_library_and_selects_it(): void
    {
        $page = $this->sectionsPage([['type' => 'hero', 'data' => ['heading' => 'Hi']]]);

        $this->actingAs($this->user(UserRole::ContentEditor));
        $lw = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $key = array_key_first($lw->get('data.sections'));

        $lw->callAction(
            TestAction::make('createOption')->schemaComponent("sections.{$key}.data.background_image_id"),
            data: ['title' => 'New hero', 'alt_text' => 'Hills', 'file' => UploadedFile::fake()->image('hero.jpg', 60, 40)],
        )->assertHasNoActionErrors();

        $asset = MediaAsset::firstWhere('title', 'New hero');
        $this->assertNotNull($asset?->file(), 'Upload should be stored in the library');
        $this->assertSame($asset->id, (int) $lw->get("data.sections.{$key}.data.background_image_id"));
    }

    public function test_picker_labels_escape_image_titles(): void
    {
        $asset = $this->asset('<img src=x onerror=alert(1)>');
        $label = (new \ReflectionMethod(MediaPicker::class, 'label'))->invoke(null, $asset);

        $this->assertStringNotContainsString('<img src=x', $label);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $label);
    }

    public function test_image_used_on_a_page_cannot_be_deleted(): void
    {
        $used = $this->asset('Used');
        $unused = $this->asset('Unused');
        $this->sectionsPage([['type' => 'hero', 'data' => ['heading' => 'Hi', 'background_image_id' => $used->id]]], 'Welcome');

        $this->actingAs($this->user(UserRole::SiteAdmin));

        Livewire::test(ManageMediaAssets::class)
            ->assertSee('Welcome') // "Used on" column
            ->callAction(TestAction::make(DeleteAction::class)->table($used))
            ->assertNotified('Image is in use')
            ->callTableBulkAction(DeleteBulkAction::class, [$used, $unused])
            ->assertNotified('Image is in use');

        $this->assertModelExists($used);
        $this->assertModelExists($unused, 'A bulk delete containing an in-use image deletes nothing');

        // The model refuses too, whatever the caller.
        $this->assertThrows(fn () => $used->delete(), MediaInUseException::class);

        Livewire::test(ManageMediaAssets::class)->callAction(TestAction::make(DeleteAction::class)->table($unused));
        $this->assertModelMissing($unused);
    }

    public function test_migration_moves_old_section_image_paths_into_the_library(): void
    {
        Storage::disk('public')->put('sections/portland-hero.png', UploadedFile::fake()->image('x.png')->get());
        $page = $this->sectionsPage([
            ['type' => 'hero', 'data' => ['heading' => 'Hi', 'background_image' => 'sections/portland-hero.png']],
            ['type' => 'image_text', 'data' => ['heading' => 'About', 'image' => 'sections/gone.png', 'image_alt' => 'x']],
        ]);

        $migration = require database_path('migrations/2026_12_02_200000_move_section_images_to_media_library.php');
        $migration->up();

        [$hero, $about] = array_column($page->fresh()->sections, 'data');
        $asset = MediaAsset::find($hero['background_image_id']);
        $this->assertSame('Welcome — hero background', $asset->title);
        $this->assertArrayNotHasKey('background_image', $hero);
        $this->assertNull($about['image_id'], 'A missing file is dropped, not fatal');
        Storage::disk('public')->assertExists('sections/portland-hero.png'); // original kept

        $migration->up(); // idempotent
        $this->assertSame(1, MediaAsset::count());

        $migration->down();
        $this->assertSame($asset->file()->getPathRelativeToRoot(), $page->fresh()->sections[0]['data']['background_image']);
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
