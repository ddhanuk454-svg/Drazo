@extends('admin.layout')
@section('title', $title . ' | DRAZOE')
@section('section-title', $sectionTitle)
@section('content')
<div class="admin-page-heading">
    <div><span class="admin-eyebrow">ADMIN WORKSPACE</span><h1>{{ $title }}</h1><p>{{ $description }}</p></div>
</div>
@if($errors->any())<div class="admin-flash error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>{{ $errors->first() }}</div>@endif
<section class="admin-panel admin-form-panel">
    <form class="admin-form" method="post" action="{{ $action }}">
        @csrf
        @if($httpMethod !== 'POST')@method($httpMethod)@endif
        @foreach($fields as $field)
            @php($fieldType = $field['type'] ?? 'text')
            @if($fieldType === 'checkbox-group')
                <fieldset class="admin-field admin-checkbox-group"><legend>{{ $field['label'] }}</legend>
                    @foreach($field['options'] as $value => $label)
                        <label class="admin-checkbox-label"><input type="checkbox" name="{{ $field['name'] }}[]" value="{{ $value }}" @checked(in_array((string) $value, array_map('strval', old($field['name'], $field['value'] ?? [])), true))><span>{{ $label }}</span></label>
                    @endforeach
                </fieldset>
            @elseif($fieldType === 'checkbox')
                <label class="admin-checkbox-label admin-field"><input type="checkbox" name="{{ $field['name'] }}" value="1" @checked((bool) ($field['value'] ?? false))><span>{{ $field['label'] }}</span></label>
            @else
                <label class="admin-field{{ $fieldType === 'textarea' ? ' admin-field-wide' : '' }}" for="field-{{ $field['name'] }}"><span>{{ $field['label'] }}@if(!empty($field['required'])) <b>*</b>@endif</span>
                    @if($fieldType === 'textarea')
                        <textarea id="field-{{ $field['name'] }}" name="{{ $field['name'] }}" rows="{{ $field['rows'] ?? 4 }}" @if(!empty($field['required'])) required @endif @if(!empty($field['readonly'])) readonly @endif>{{ $field['value'] ?? '' }}</textarea>
                    @elseif($fieldType === 'select')
                        <select id="field-{{ $field['name'] }}" name="{{ $field['name'] }}" @if(!empty($field['required'])) required @endif>
                            @foreach($field['options'] as $value => $label)<option value="{{ $value }}" @selected((string) ($field['value'] ?? '') === (string) $value)>{{ $label }}</option>@endforeach
                        </select>
                    @else
                        <input id="field-{{ $field['name'] }}" type="{{ $fieldType }}" name="{{ $field['name'] }}" value="{{ $field['value'] ?? '' }}" @if(isset($field['step'])) step="{{ $field['step'] }}" @endif @if(!empty($field['required'])) required @endif @if(!empty($field['readonly'])) readonly @endif>
                    @endif
                </label>
            @endif
        @endforeach
        <div class="admin-form-actions"><button type="submit" class="admin-primary-button">{{ $submitLabel }}</button><a class="admin-secondary-button" href="{{ route('admin.dashboard') }}">Cancel</a></div>
    </form>
</section>
@endsection
