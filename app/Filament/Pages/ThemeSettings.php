<?php

namespace App\Filament\Pages;

use App\Models\Theme;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * System → Theme: the site's colours and fonts (Site Admins only).
 *
 * These are the only colours and fonts offered in the page builder's Design panel.
 * Core colours are used by the site's stylesheets and can be changed but not removed;
 * extra colours can be added and removed. Sections using a removed colour fall back
 * to their standard look.
 */
class ThemeSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Theme';

    protected static ?string $title = 'Theme';

    protected static ?string $slug = 'theme';

    protected string $view = 'filament-panels::pages.page';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSiteAdmin();
    }

    public function mount(): void
    {
        $theme = $this->theme();
        $palette = $theme->palette();

        $this->form->fill([
            'colors' => array_map(fn ($key) => $palette[$key]['value'], array_combine(
                array_keys(config('theme.colors')),
                array_keys(config('theme.colors')),
            )),
            'extra_colors' => array_values(array_map(
                fn ($key) => ['key' => $key, 'name' => $palette[$key]['name'], 'value' => $palette[$key]['value']],
                array_diff(array_keys($palette), array_keys(config('theme.colors'))),
            )),
            'fonts' => [
                'heading' => $theme->fonts['heading'] ?? config('theme.default_fonts.heading'),
                'body' => $theme->fonts['body'] ?? config('theme.default_fonts.body'),
            ],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $fonts = array_map(fn ($f) => $f['label'], Theme::availableFonts());

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Colours')
                    ->description('Core colours are used throughout the site’s design.')
                    ->columns(3)
                    ->schema(array_map(
                        fn (string $key, array $c) => static::colorPicker("colors.{$key}")
                            ->label($c['label'])
                            ->helperText($c['help']),
                        array_keys(config('theme.colors')),
                        config('theme.colors'),
                    )),
                Section::make('Extra colours')
                    ->description('More colours for editors to choose in the page builder’s Design panel.')
                    ->schema([
                        Repeater::make('extra_colors')
                            ->hiddenLabel()
                            ->schema([
                                // Stable id, so renaming a colour keeps the sections that use it.
                                Hidden::make('key')
                                    ->default(fn () => 'c-'.Str::lower(Str::random(6)))
                                    ->rules(['required', 'regex:'.Theme::KEY]),
                                Grid::make(2)->schema([
                                    TextInput::make('name')->required()->maxLength(40),
                                    static::colorPicker('value')->label('Colour'),
                                ]),
                            ])
                            ->itemLabel(fn (array $state) => $state['name'] ?? null)
                            ->defaultItems(0)
                            ->reorderable()
                            ->addActionLabel('Add colour'),
                    ]),
                Section::make('Fonts')
                    ->columns(2)
                    ->schema([
                        Select::make('fonts.heading')->label('Heading font')->options($fonts)->required()->in(array_keys($fonts)),
                        Select::make('fonts.body')->label('Text font')->options($fonts)->required()->in(array_keys($fonts)),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save theme')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();

        $this->theme()->fill([
            'colors' => array_intersect_key($data['colors'], config('theme.colors')),
            'extra_colors' => array_values(array_map(
                fn (array $c) => ['key' => $c['key'], 'name' => $c['name'], 'value' => $c['value']],
                $data['extra_colors'] ?? [],
            )),
            'fonts' => $data['fonts'],
        ])->save();

        Notification::make()->success()->title('Theme saved')->send();
    }

    protected static function colorPicker(string $name): ColorPicker
    {
        return ColorPicker::make($name)->hex()->required()->regex(Theme::HEX);
    }

    /** The active theme record, created from the defaults if there is none. */
    protected function theme(): Theme
    {
        return Theme::query()->where('is_active', true)->first()
            ?? new Theme(['name' => 'Default', 'is_active' => true, 'colors' => [], 'extra_colors' => [], 'fonts' => []]);
    }
}
