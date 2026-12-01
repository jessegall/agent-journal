<?php

declare(strict_types=1);

namespace App\Http\Requests\Profiles;

use App\Http\Requests\Web\Concerns\ReadsRouteValue;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The Accounts page's query: the account read, whether an account is being added, the page of the list and of the
 * account's usage, and the local page Back leads to.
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
            'add' => [
                'nullable',
                'in:0,1',
            ],
            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'usage_page' => [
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

    public function isAdding(): bool
    {
        return $this->string('add')->toString() === '1';
    }

    public function page(): int
    {
        return $this->integer('page', 1);
    }

    public function usagePage(): int
    {
        return $this->integer('usage_page', 1);
    }

    public function back(): string|null
    {
        if ($this->filled('back')) {
            return $this->string('back')->toString();
        }

        return null;
    }
}
