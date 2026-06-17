<?php

namespace App\Http\Requests;

use App\Models\Attachment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePrivateThreadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:20000'],
            'recipients' => ['required', 'array', 'min:1'],
            'recipients.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id'),
                Rule::notIn([$this->user()->id]),
            ],
            ...Attachment::uploadRules(),
        ];
    }

    /**
     * The full participant list for the conversation: the chosen recipients
     * plus the author.
     *
     * @return list<int>
     */
    public function participantIds(): array
    {
        $ids = array_map('intval', $this->input('recipients', []));
        $ids[] = (int) $this->user()->id;

        return array_values(array_unique($ids));
    }
}
