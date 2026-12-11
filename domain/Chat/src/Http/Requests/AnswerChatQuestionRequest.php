<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An answer to a question an agent asked in a chat.
 */
final class AnswerChatQuestionRequest extends FormRequest
{
    /**
     * The rules the answer follows.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'answer' => [
                'required',
                'string',
                'max:20000',
            ],
        ];
    }

    /**
     * The answer's text.
     */
    public function answer(): string
    {
        return $this->string('answer')->toString();
    }

    /**
     * The id of the chat the question was asked in.
     */
    public function inboxId(): string
    {
        return (string) $this->route('inbox');
    }

    /**
     * The id of the question.
     */
    public function questionId(): string
    {
        return (string) $this->route('question');
    }
}
