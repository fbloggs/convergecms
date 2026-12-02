<?php

namespace App\Filament\Forms;

use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Models\MediaAsset;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Picks an image from the Media Library (stores the MediaAsset id), with a
 * "+" button that uploads a new image into the library and selects it.
 */
class MediaPicker
{
    public static function make(string $name): Select
    {
        return Select::make($name)
            ->searchable()
            ->allowHtml() // option labels are built from escaped values only — see label()
            ->options(fn () => static::labels(MediaAsset::with('media')->latest()->limit(50)->get()))
            ->getSearchResultsUsing(fn (string $search) => static::labels(
                MediaAsset::with('media')
                    ->where('title', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->latest()->limit(50)->get()
            ))
            ->getOptionLabelUsing(fn ($value) => ($asset = MediaAsset::with('media')->find($value)) ? static::label($asset) : null)
            ->rules(['nullable', 'integer', 'exists:media_assets,id'])
            ->helperText('Choose from the Media Library, or use + to upload a new image.')
            ->createOptionForm(fn (Schema $schema) => $schema->model(MediaAsset::class)->components(MediaAssetResource::fields()))
            ->createOptionUsing(function (array $data, Schema $schema): int {
                $asset = MediaAsset::create($data);
                $schema->model($asset)->saveRelationships(); // stores the uploaded file

                return $asset->getKey();
            })
            ->createOptionAction(fn (Action $action) => $action
                ->modalHeading('Upload to Media Library')
                ->tooltip('Upload a new image')
                ->visible(fn () => Gate::allows('create', MediaAsset::class)));
    }

    /** @return array<int, string> */
    protected static function labels(Collection $assets): array
    {
        return $assets->mapWithKeys(fn (MediaAsset $a) => [$a->getKey() => static::label($a)])->all();
    }

    protected static function label(MediaAsset $asset): string
    {
        $thumb = $asset->file()?->getUrl('thumb');

        return '<span style="display:flex;align-items:center;gap:.6rem">'
            .($thumb ? '<img src="'.e($thumb).'" alt="" style="width:2.5rem;height:2.5rem;object-fit:cover;border-radius:.25rem;flex:none">' : '')
            .'<span>'.e($asset->title).'</span></span>';
    }
}
