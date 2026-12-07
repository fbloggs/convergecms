<?php

namespace App\Models;

use App\Exceptions\ComponentInUseException;
use Illuminate\Database\Eloquent\Model;

/**
 * A reusable design built by a Site Admin under Content → Components, such as a card:
 * a styled container holding an ordered list of elements (image, heading, text,
 * button, icon, divider, spacer, row). Elements marked as slots are filled in each
 * time the component is used, in a Card grid section; everything else is fixed.
 *
 * Pages store only the component id and the slot values, so changing a component
 * changes every page that uses it. Rendered by resources/views/cms-components/.
 */
class DesignComponent extends Model
{
    protected $fillable = ['name', 'description', 'container', 'elements'];

    protected function casts(): array
    {
        return [
            'container' => 'array',
            'elements' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DesignComponent $component) {
            $component->created_by ??= auth()->id();
        });

        static::deleting(function (DesignComponent $component) {
            if ($pages = static::usage()[$component->getKey()] ?? []) {
                throw new ComponentInUseException($component, $pages);
            }
        });
    }

    /**
     * Elements as a list of ['type' => …, 'data' => […]], whether stored as a list or
     * as Filament Builder state keyed by uuid. Row children are normalised too.
     *
     * @return array<int, array{type: string, data: array<string, mixed>}>
     */
    public static function normalise(mixed $elements): array
    {
        $list = [];

        foreach (is_array($elements) ? $elements : [] as $element) {
            if (! is_array($element) || ! is_string($element['type'] ?? null)) {
                continue;
            }

            $data = is_array($element['data'] ?? null) ? $element['data'] : [];

            if ($element['type'] === 'row') {
                $data['children'] = static::normalise($data['children'] ?? []);
            }

            $list[] = ['type' => $element['type'], 'data' => $data];
        }

        return $list;
    }

    /** @return array<int, array{type: string, data: array<string, mixed>}> */
    public function elementList(): array
    {
        return static::normalise($this->elements);
    }

    /**
     * Elements editors fill in, in order, including those inside rows.
     *
     * @return array<int, array{type: string, data: array<string, mixed>}>
     */
    public function slots(): array
    {
        $slots = [];

        $walk = function (array $elements) use (&$walk, &$slots) {
            foreach ($elements as $element) {
                if ($element['type'] === 'row') {
                    $walk($element['data']['children']);
                } elseif (($element['data']['slot'] ?? false) && filled($element['data']['key'] ?? null)) {
                    $slots[] = $element;
                }
            }
        };
        $walk($this->elementList());

        return $slots;
    }

    /**
     * Which pages use which components, from Card grid sections.
     *
     * @return array<int, array<int, string>> component id => page titles
     */
    public static function usage(): array
    {
        $map = [];

        Page::withTrashed()->whereNotNull('sections')->get(['id', 'title', 'sections'])
            ->each(function (Page $page) use (&$map) {
                foreach ($page->sections ?? [] as $section) {
                    $id = $section['data']['component_id'] ?? null;

                    if (($section['type'] ?? null) === 'card_grid' && is_numeric($id)) {
                        $map[(int) $id][$page->id] = $page->title;
                    }
                }
            });

        return array_map(array_values(...), $map);
    }
}
