<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Domain\Chat\Http\Requests\Concerns\ChecksChatInput;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * What a page reports of a message that did not arrive.
 */
#[Scoped]
final class LostMessageRequest extends ChatRequest implements ChecksChatInput
{
    /**
     * The rules of the facts: the answer's status is left out when none came.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            'files' => ['required', 'integer', 'min:0'],
            'bytes' => ['required', 'integer', 'min:0'],
            'seconds' => ['required', 'integer', 'min:0'],
            'status' => ['nullable', 'integer', 'between:100,599'],
        ];
    }

    /**
     * How many files the message had and their size together, how long its last send took, and the answer's status,
     * which is 0 when none came.
     *
     * @return array<string, int>
     */
    public function facts(): array
    {
        return [
            'files' => $this->integer('files'),
            'bytes' => $this->integer('bytes'),
            'seconds' => $this->integer('seconds'),
            'status' => $this->integer('status'),
        ];
    }
}
