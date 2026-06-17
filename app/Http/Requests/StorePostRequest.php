<?php

namespace App\Http\Requests;

use App\Models\Attachment;
use App\Models\Post;
use App\Models\Thread;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostRequest extends FormRequest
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
        /** @var Thread $thread */
        $thread = $this->route('thread');

        return [
            'body' => ['required', 'string', 'max:20000'],
            'visibility' => ['nullable', Rule::in([Post::VISIBILITY_PUBLIC, Post::VISIBILITY_RESTRICTED])],
            'audience' => [Rule::requiredIf($this->isRestricted()), 'array', 'min:1'],
            'audience.*' => ['integer', 'distinct', Rule::exists('users', 'id')],
            // A quoted post must be another post in this same thread.
            'quoted_post_id' => ['nullable', 'integer', Rule::exists('posts', 'id')->where('thread_id', $thread->id)],
            ...Attachment::uploadRules(),
        ];
    }

    /**
     * Reject a quote whose target the member is not allowed to see, so a
     * restricted post cannot be pulled into a reply by someone outside it.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $quoted = $this->quotedPost();

            if ($quoted && $this->user()->cannot('view', $quoted)) {
                $validator->errors()->add('quoted_post_id', 'You cannot quote that post.');
            }
        });
    }

    /**
     * Whether the member asked to limit who can see this reply.
     */
    public function isRestricted(): bool
    {
        return $this->input('visibility') === Post::VISIBILITY_RESTRICTED;
    }

    /**
     * The chosen audience member ids, always including the author so the
     * restricted post stays visible to whoever wrote it.
     *
     * @return list<int>
     */
    public function audienceIds(): array
    {
        $ids = array_map('intval', $this->input('audience', []));
        $ids[] = (int) $this->user()->id;

        return array_values(array_unique($ids));
    }

    /**
     * The post being quoted, if one was chosen and exists.
     */
    public function quotedPost(): ?Post
    {
        $id = $this->input('quoted_post_id');

        return $id ? Post::query()->with('audience')->find($id) : null;
    }
}
