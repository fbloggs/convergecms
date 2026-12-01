<?php

namespace App\Nova\Fields;

use Laravel\Nova\Fields\Field;
use Laravel\Nova\Http\Requests\NovaRequest;

class TiptapField extends Field
{
    public $component = 'tiptap-field';

    public $fullWidth = true;

    /**
     * Decode the incoming JSON string and store as a PHP array so the
     * model's 'array' cast can re-encode it for the DB.
     */
    protected function fillAttribute(NovaRequest $request, $requestAttribute, $model, $attribute, $pivot = null): mixed
    {
        $raw = $request->input($requestAttribute);

        $model->setAttribute(
            $attribute,
            ($raw !== null && $raw !== '') ? json_decode($raw, true) : null
        );

        return [];
    }
}
