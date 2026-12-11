<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The fields of a new task.
 */
final class CreateTaskRequest extends FormRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'max:200',
            ],
            'brief' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * The title the task is made with.
     */
    public function title(): string
    {
        return $this->string('title')->toString();
    }

    /**
     * The brief the task is made with.
     */
    public function brief(): string
    {
        return $this->string('brief')->toString();
    }
}
