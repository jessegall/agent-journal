<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Profiles;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The Accounts page's query: the account read, whether an account is being added, the page of the list, and the
 * local page Back leads to.
 *
 * @deprecated
 */
#[Scoped]
final class AccountsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'back' => [
                'nullable',
                'string',
                'max:200',
                'regex:#\A/(?!/)[A-Za-z0-9/?=&._-]*\z#',
            ],
        ];
    }

    public function page(): int
    {
        return $this->integer('page', 1);
    }

    public function back(): string|null
    {
        if ($this->filled('back')) {
            return $this->string('back')->toString();
        }

        return null;
    }
}
