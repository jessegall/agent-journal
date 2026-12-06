<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

#[Scoped]
final class StartSequenceRunRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['session' => ['required', 'ulid']];
    }

    public function sessionId(): string
    {
        return $this->string('session')->toString();
    }
}
