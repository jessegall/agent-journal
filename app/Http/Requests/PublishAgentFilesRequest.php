<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The agents a user publishes the newest files to.
 */
final class PublishAgentFilesRequest extends FormRequest
{
    /**
     * The agents must be a list of actor ids.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'actors' => [
                'required',
                'array',
            ],
            'actors.*' => [
                'string',
                'ulid',
            ],
        ];
    }

    /**
     * The ids of the agents to publish to.
     *
     * @return list<string>
     */
    public function actorIds(): array
    {
        return array_values($this->validated('actors'));
    }
}
