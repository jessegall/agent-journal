<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Profiles;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner's confirmed start of signing a saved account in again; the page's Idempotency-Key header names this
 * click, so a repeat answers the same attempt.
 *
 * @deprecated
 */
#[Scoped]
final class SignInAgainRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function accountId(): string
    {
        return (string) $this->route('account');
    }
}
