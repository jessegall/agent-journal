<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A visit to the link of an invite, by anyone who has it.
 */
#[Scoped]
final class JournalInviteShowRequest extends FormRequest
{
    /**
     * Nothing is typed on this page.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
