<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

// Checks the filter values on the events list: /events?club=2&date=2027-01-15.
class EventFilterRequest extends FormRequest
{
    /**
     * When a value is wrong, go to the plain events list (with the error shown).
     * Without this, Laravel goes "back", and on a GET page "back" can be this same
     * bad URL, which sends the browser round in circles: "too many redirects".
     */
    protected $redirectRoute = 'events.index';

    /**
     * Everyone, guests included, may filter the events list.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'club' => ['nullable', 'integer', 'exists:clubs,id'],
            'date' => ['nullable', 'date'],
        ];
    }
}
