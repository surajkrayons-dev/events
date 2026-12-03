<?php

namespace App\Support;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrationFields
{
    public const CHOICE_TYPES = ['select', 'radio', 'checkboxes'];

    public static function definitionRules(): array
    {
        return [
            'fields' => ['sometimes', 'array', 'max:30'],
            'fields.*' => ['required', 'array:label,type,required,options'],
            'fields.*.label' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'fields.*.type' => ['required', Rule::in(array_keys(EventCatalog::fieldTypes()))],
            'fields.*.required' => ['sometimes', 'boolean'],
            'fields.*.options' => ['nullable', 'string', 'max:1800'],
        ];
    }

    public static function definition(array $rows): array
    {
        $fields = [];

        foreach ($rows as $index => $row) {
            $options = [];

            if (in_array($row['type'], self::CHOICE_TYPES, true)) {
                $lines = preg_split('/\R/u', $row['options'] ?? '') ?: [];
                $options = array_values(array_unique(array_filter(array_map('trim', $lines), fn ($line) => $line !== '')));

                if (count($options) < 2 || count($options) > 20 || max(array_map('mb_strlen', $options)) > 80) {
                    throw ValidationException::withMessages([
                        "fields.$index.options" => 'Enter 2–20 distinct choices for '.$row['label'].', one per line and up to 80 characters each.',
                    ]);
                }
            }

            $fields[] = [
                'label' => $row['label'],
                'type' => $row['type'],
                'required' => (bool) ($row['required'] ?? false),
                'options' => $options,
            ];
        }

        return $fields;
    }

    public static function answers(Request $request, Event $event): array
    {
        $rules = ['attendee_name' => ['required', 'string', 'max:100'], 'answers' => ['sometimes', 'array', 'max:30']];
        $labels = ['attendee_name' => 'full name'];

        foreach ($event->form_fields as $index => $field) {
            $key = "answers.$index";
            $rules[$key] = [$field['required'] ? 'required' : 'nullable', ...match ($field['type']) {
                'email' => ['string', 'email', 'max:254'],
                'tel' => ['string', 'regex:/\A[+0-9() .-]{6,30}\z/', 'regex:/[0-9]/'],
                'number' => ['numeric'],
                'date' => ['date_format:Y-m-d'],
                'select', 'radio' => ['string', Rule::in($field['options'])],
                'checkboxes' => ['array', 'list', 'max:'.count($field['options'])],
                'consent' => [$field['required'] ? 'accepted' : Rule::in(['1'])],
                'textarea' => ['string', 'max:2000'],
                default => ['string', 'max:255'],
            }];
            $labels[$key] = $field['label'];

            if ($field['type'] === 'checkboxes') {
                $rules["$key.*"] = ['required', 'string', 'distinct', Rule::in($field['options'])];
                $labels["$key.*"] = $field['label'];
            }
        }

        $data = $request->validate($rules, [], $labels);
        $answers = [];

        foreach ($event->form_fields as $index => $field) {
            $value = $data['answers'][$index] ?? null;
            if ($value !== null) {
                $answers[] = ['label' => $field['label'], 'value' => $field['type'] === 'consent' ? 'Accepted' : $value];
            }
        }

        return ['attendee_name' => $data['attendee_name'], 'answers' => $answers];
    }
}
