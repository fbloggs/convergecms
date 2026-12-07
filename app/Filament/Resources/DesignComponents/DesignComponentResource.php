<?php

namespace App\Filament\Resources\DesignComponents;

use App\Exceptions\ComponentInUseException;
use App\Filament\Forms\ComponentElements;
use App\Filament\Resources\DesignComponents\Pages\CreateDesignComponent;
use App\Filament\Resources\DesignComponents\Pages\EditDesignComponent;
use App\Filament\Resources\DesignComponents\Pages\ListDesignComponents;
use App\Models\DesignComponent;
use App\Support\ComponentDesign as CD;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Content → Components: Site Admins design reusable components (cards) from
 * elements, with a live preview. Editors use them in Card grid sections.
 */
class DesignComponentResource extends Resource
{
    protected static ?string $model = DesignComponent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'component';

    protected static ?string $navigationLabel = 'Components';

    protected static ?string $slug = 'components';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'xl' => 3])->columnSpanFull()->schema([
                Grid::make(1)->columnSpan(['xl' => 2])->schema([
                    Section::make('Details')->columns(2)->schema([
                        TextInput::make('name')->required()->maxLength(80)->live(onBlur: true)
                            ->helperText('Editors pick components by this name.'),
                        TextInput::make('description')->maxLength(200)
                            ->helperText('Optional: what it’s for.'),
                    ]),
                    Section::make('Card style')->columns(3)->collapsible()->schema([
                        ComponentElements::color('container.background', 'Background'),
                        ComponentElements::color('container.text_color', 'Text colour'),
                        ComponentElements::select('container.padding', 'Padding', CD::labels(CD::PADDING))->placeholder('Medium'),
                        ComponentElements::select('container.border', 'Border', CD::BORDER)->placeholder('None'),
                        ComponentElements::color('container.border_color', 'Border colour')->placeholder('Stone')
                            ->visible(fn (Get $get) => in_array($get('container.border'), ['thin', 'accent'], true)),
                        ComponentElements::select('container.radius', 'Corners', CD::labels(CD::RADIUS))->placeholder('Square'),
                        ComponentElements::select('container.shadow', 'Shadow', CD::labels(CD::SHADOW))->placeholder('None'),
                        ComponentElements::select('container.align', 'Text alignment', CD::ALIGN)->placeholder('Left'),
                    ]),
                    Section::make('Elements')->schema([ComponentElements::make()]),
                ]),
                Section::make('Preview')
                    ->description('Empty fields show sample content.')
                    ->columnSpan(['xl' => 1])
                    ->extraAttributes(['style' => 'position: sticky; top: 5rem; align-self: start'])
                    ->schema([
                        View::make('filament.component-preview')
                            ->viewData(fn (Get $get) => [
                                'container' => (array) ($get('container') ?? []),
                                'elements' => (array) ($get('elements') ?? []),
                            ]),
                    ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->description(fn (DesignComponent $r) => $r->description),
                TextColumn::make('elements')->label('Elements')
                    ->state(fn (DesignComponent $r) => count($r->elementList())),
                TextColumn::make('used_on')->label('Used on')
                    ->state(fn (DesignComponent $r) => static::usage()[$r->getKey()] ?? [])
                    ->badge()->placeholder('Not used'),
                TextColumn::make('updated_at')->label('Last changed')->since()->sortable(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                ReplicateAction::make()
                    ->label('Duplicate')
                    ->modalDescription('Makes a copy you can change without affecting the original.')
                    ->beforeReplicaSaved(fn (DesignComponent $replica) => $replica->name = $replica->name.' (copy)')
                    ->successRedirectUrl(fn (DesignComponent $replica) => static::getUrl('edit', ['record' => $replica])),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, DesignComponent $record) {
                        if ($pages = static::usage()[$record->getKey()] ?? []) {
                            Notification::make()->danger()->title('Component is in use')
                                ->body((new ComponentInUseException($record, $pages))->getMessage())
                                ->persistent()->send();
                            $action->cancel();
                        }
                    }),
            ]);
    }

    /** @return array<int, array<int, string>> */
    protected static function usage(): array
    {
        return once(fn () => DesignComponent::usage());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDesignComponents::route('/'),
            'create' => CreateDesignComponent::route('/create'),
            'edit' => EditDesignComponent::route('/{record}/edit'),
        ];
    }
}
