{{--
    One component (card). Expects:
      $component  App\Models\DesignComponent (may be unsaved, for the admin preview)
      $slots      array  slot key => values from the card ([] for none)
      $preview    bool   show sample content in empty slots (admin preview only)
--}}
@php($preview ??= false)
<div{!! \App\Support\ComponentDesign::cardAttributes($component->container ?? []) !!}>
    @foreach ($component->elementList() as $element)
        @include('cms-components.element', ['element' => $element, 'slots' => $slots ?? [], 'preview' => $preview])
    @endforeach
</div>
