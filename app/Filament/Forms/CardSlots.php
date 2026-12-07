<?php

namespace App\Filament\Forms;

use App\Models\DesignComponent;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;

/**
 * The fields for one card in a Card grid section: one per slot of the chosen
 * component, stored under slots.{element key}. An empty field uses the
 * component's default, shown as the placeholder.
 */
class CardSlots
{
    /** @return array<int, mixed> */
    public static function for(mixed $componentId): array
    {
        $component = is_numeric($componentId) ? DesignComponent::find($componentId) : null;

        if (! $component) {
            return [];
        }

        $fields = [];

        foreach ($component->slots() as $element) {
            $d = $element['data'];
            $path = 'slots.'.$d['key'];
            $label = filled($d['slot_label'] ?? null) ? $d['slot_label'] : ucfirst($element['type']);

            $fields[] = match ($element['type']) {
                'image' => MediaPicker::make("{$path}.image_id")->label($label)
                    ->helperText(filled($d['image_id'] ?? null) ? 'Leave empty to use the component’s default image.' : null),
                'heading' => TextInput::make("{$path}.text")->label($label)->maxLength(200)
                    ->placeholder($d['text'] ?? null),
                'text' => RichEditor::make("{$path}.body")->label($label)
                    ->toolbarButtons([['bold', 'italic', 'link'], ['bulletList'], ['undo', 'redo']]),
                'button' => Grid::make(2)->schema([
                    TextInput::make("{$path}.label")->label("{$label}: label")->maxLength(60)
                        ->placeholder($d['label'] ?? 'Read more'),
                    TextInput::make("{$path}.url")->label("{$label}: link")
                        ->placeholder($d['url'] ?? '/about or https://…')
                        ->rules(['nullable', 'regex:~^(/(?!/)|#|https?://|mailto:|tel:)~i'])
                        ->validationMessages(['regex' => 'Use a site path like /about, an #anchor, or a full https:// link.']),
                ]),
                'icon' => TextInput::make("{$path}.icon")->label($label)->maxLength(8)
                    ->placeholder($d['icon'] ?? '📖'),
                default => null,
            };
        }

        return array_values(array_filter($fields));
    }

    /** Card label in the editor: its first filled heading slot. */
    public static function label(mixed $componentId, array $state): ?string
    {
        $component = is_numeric($componentId) ? DesignComponent::find($componentId) : null;

        foreach ($component?->slots() ?? [] as $element) {
            if ($element['type'] === 'heading' && filled($text = $state['slots'][$element['data']['key']]['text'] ?? null)) {
                return $text;
            }
        }

        return null;
    }
}
