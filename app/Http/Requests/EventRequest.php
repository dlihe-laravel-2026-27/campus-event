<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // This one request is used for both forms. When editing, the URL holds the event
        // (/events/5), and route('event') returns it. When creating, there is no event yet.
        $event = $this->route('event');

        if ($event === null) {
            return $this->user()->can('create', Event::class);
        }

        // Returning false stops the request with 403 Forbidden, before any validation runs.
        return $this->user()->can('update', $event);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // exists: the chosen club must be a real row in the clubs table.
            'club_id' => ['required', 'exists:clubs,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'venue' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date', 'after:now'],
            // nullable: leaving it empty is allowed and means "unlimited".
            'capacity' => ['nullable', 'integer', 'min:1'],
            // image: jpg, jpeg, png, bmp, gif or webp (Laravel checks the file's contents, not only its name).
            // max:2048 is in kilobytes, so 2 MB, the same as PHP's default upload limit.
            'poster' => ['nullable', 'image', 'max:2048'],
        ];
    }

    /**
     * Friendlier names for the fields in error messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'club_id' => 'club',
            'starts_at' => 'start date and time',
        ];
    }
}
