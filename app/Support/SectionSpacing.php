<?php

namespace App\Support;

/**
 * The "Space above / Space below" choices on page-builder sections.
 *
 * A choice is output as an inline CSS variable (--cms-space-above / --cms-space-below)
 * on the section, which sections.css uses for padding. Leaving it on "Default" sets
 * no variable, so the section keeps its own padding from sections.css.
 */
class SectionSpacing
{
    /** Choice => padding. Also the order shown in the dropdown. */
    public const SIZES = [
        'none' => '0',
        'small' => '1.5rem',
        'medium' => '3rem',
        'large' => '6rem',
        'xlarge' => '9rem',
    ];

    /** @return array<string, string> options for the admin dropdowns */
    public static function options(): array
    {
        return [
            'none' => 'None',
            'small' => 'Small',
            'medium' => 'Medium',
            'large' => 'Large',
            'xlarge' => 'Extra large',
        ];
    }

    /**
     * A ` style="..."` attribute for the section's opening tag, or '' when both are Default.
     * Safe to echo unescaped: only values from SIZES are ever output.
     */
    public static function attribute(array $data): string
    {
        $vars = '';

        foreach (['space_above' => '--cms-space-above', 'space_below' => '--cms-space-below'] as $key => $var) {
            if (isset(self::SIZES[$data[$key] ?? ''])) {
                $vars .= $var.': '.self::SIZES[$data[$key]].';';
            }
        }

        return $vars === '' ? '' : ' style="'.$vars.'"';
    }
}
