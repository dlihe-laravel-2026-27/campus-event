<?php

namespace App\Http\Requests;

use App\Models\Club;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClubRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // The same pattern as EventRequest: a club in the URL means we are editing it.
        $club = $this->route('club');

        if ($club === null) {
            return $this->user()->can('create', Club::class);
        }

        return $this->user()->can('update', $club);
    }

    /**
     * Runs before validation. We make the slug from the name here, so it is
     * validated like any other field: "Chess Club" -> "chess-club".
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug((string) $this->input('name')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // We check the slug, not the name: "Music Club" and "Music-Club" are different names
            // but would get the same URL. When editing, ignore() skips the club being edited,
            // otherwise saving it without changing the name would fail with "already taken".
            'slug' => ['required', Rule::unique('clubs', 'slug')->ignore($this->route('club'))],
            'description' => ['nullable', 'string'],
        ];
    }

    /**
     * The slug isn't a field on the form, so explain its errors in terms of the name.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.required' => 'The name must contain at least one letter or number.',
            'slug.unique' => 'There is already a club with this name.',
        ];
    }
}
