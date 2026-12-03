@php
    $name = "answers[$index]";
    $oldAnswer = $draftAnswers[$index] ?? null;
    $value = is_scalar($oldAnswer) ? (string) $oldAnswer : '';
    $choiceGroup = in_array($field['type'], ['radio', 'checkboxes'], true);
@endphp

@if ($choiceGroup)
    <fieldset class="option-group">
        <legend>{{ $field['label'] }} @if ($field['required'])<span class="required-text">*</span>@endif</legend>
        @foreach ($field['options'] as $option)
            <label class="check-label">
                @if ($field['type'] === 'checkboxes')
                    <input type="checkbox" name="{{ $name }}[]" value="{{ $option }}" @checked(in_array($option, (array) $oldAnswer, true))>
                @else
                    <input type="radio" name="{{ $name }}" value="{{ $option }}" @checked($value === $option) @required($field['required'])>
                @endif
                {{ $option }}
            </label>
        @endforeach
    </fieldset>
@elseif ($field['type'] === 'consent')
    <label class="check-label"><input type="checkbox" name="{{ $name }}" value="1" @checked($value === '1') @required($field['required'])>
        {{ $field['label'] }} @if ($field['required'])<span class="required-text">*</span>@endif
    </label>
@else
    <label class="field">
        <span>{{ $field['label'] }} @if ($field['required'])<span class="required-text">*</span>@endif</span>
        @switch($field['type'])
            @case('textarea')
                <textarea name="{{ $name }}" rows="3" maxlength="2000" @required($field['required'])>{{ $value }}</textarea>
                @break
            @case('select')
                <select name="{{ $name }}" aria-label="{{ $field['label'] }}" @required($field['required'])>
                    <option value="">Select an option</option>
                    @foreach ($field['options'] as $option)<option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>@endforeach
                </select>
                @break
            @default
                <input name="{{ $name }}" type="{{ $field['type'] }}" value="{{ $value }}" @required($field['required'])
                       @if ($field['type'] === 'number') step="any" @endif
                       @if (in_array($field['type'], ['text', 'email', 'tel'], true)) maxlength="{{ match ($field['type']) { 'tel' => 30, 'email' => 254, default => 255 } }}" @endif>
        @endswitch
    </label>
@endif
