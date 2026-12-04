<?php

/*
| Site theme: the colours and fonts that editors choose from in the page builder's
| Design panel. The live values are stored in the `themes` table and edited by Site
| Admins under System → Theme; the values here are the defaults (the Portland design)
| and the list of fonts the site can use.
*/

return [

    /*
    | Core colours. The site's stylesheets use these, as --cms-{key}, so they can be
    | changed but not removed. Site Admins can add extra colours in the admin.
    */
    'colors' => [
        'cream' => ['label' => 'Cream', 'help' => 'Page background', 'default' => '#faf7f2'],
        'warm-white' => ['label' => 'Warm white', 'help' => 'Feature boxes, contact form, footer bar', 'default' => '#fff9f3'],
        'white' => ['label' => 'White', 'help' => 'Text and service-times boxes', 'default' => '#ffffff'],
        'stone' => ['label' => 'Stone', 'help' => 'Feature band, light call to action', 'default' => '#e8e0d4'],
        'stone-line' => ['label' => 'Stone line', 'help' => 'Borders and form fields', 'default' => '#d4cab8'],
        'text' => ['label' => 'Text', 'help' => 'Headings and dark call to action', 'default' => '#2c2519'],
        'body' => ['label' => 'Body text', 'help' => 'Paragraphs', 'default' => '#4a4035'],
        'muted' => ['label' => 'Muted text', 'help' => 'Small print', 'default' => '#7a6e62'],
        'gold' => ['label' => 'Gold', 'help' => 'Accent: dividers, buttons, eyebrows', 'default' => '#b08d57'],
        'gold-dark' => ['label' => 'Gold dark', 'help' => 'Links and outline buttons', 'default' => '#8a6d3f'],
        'dark' => ['label' => 'Dark', 'help' => 'Hero and footer background', 'default' => '#1a1410'],
    ],

    /*
    | Fonts the site loads (see the `fonts` list in vite.config.js). Adding one here
    | without loading it there falls back to the next font in its stack.
    */
    'fonts' => [
        'lora' => ['label' => 'Lora (serif)', 'stack' => "'Lora', Georgia, serif"],
        'source-sans-3' => ['label' => 'Source Sans 3 (sans-serif)', 'stack' => "'Source Sans 3', ui-sans-serif, system-ui, sans-serif"],
        'instrument-sans' => ['label' => 'Instrument Sans (sans-serif)', 'stack' => "'Instrument Sans', ui-sans-serif, system-ui, sans-serif"],
    ],

    /* Theme font roles => default font key. */
    'default_fonts' => [
        'heading' => 'lora',
        'body' => 'source-sans-3',
    ],

];
