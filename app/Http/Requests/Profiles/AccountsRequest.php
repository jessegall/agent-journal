<?php

declare(strict_types=1);

namespace App\Http\Requests\Profiles;

use App\Http\Requests\Web\Concerns\ReadsRouteValue;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The Accounts page's query: the account read, whether an account is being added, the page of the list, and the
 * local page Back leads to.
 */
final class AccountsRequest extends FormRequest
{
    use ReadsRouteValue;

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

    /**
     * The account opened at its own address beside the list; none on the list's own address.
     */
    public function account(): string|null
    {
        if ($this->hasRouteValue('account')) {
            return strtolower($this->routeText('account'));
        }

        return null;
    }

    /**
     * Whether the address opens the add-account sign-in, for a new account or one signed in again.
     */
    public function isAdding(): bool
    {
        return $this->routeIs('accounts.new', 'accounts.renewal');
    }

    /**
     * The account the address signs in again, or none.
     */
    public function renewedAccount(): string|null
    {
        if (! $this->routeIs('accounts.renewal')) {
            return null;
        }

        return $this->account();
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
