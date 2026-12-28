<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The request of an agent's container to start the Docker of the project it works in.
 */
#[Scoped]
final class StartProjectDockerRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['container' => ['required', 'string', 'regex:/\A[a-f0-9]{12,64}\z/']];
    }

    /**
     * The name the container has for itself: the start of its id.
     */
    public function container(): string
    {
        return $this->validated('container');
    }
}
