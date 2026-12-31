<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Opens a new chat about a project.
 */
#[Scoped]
final class OpenProjectChatRequest extends FormRequest
{
    /**
     * It takes no input.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
