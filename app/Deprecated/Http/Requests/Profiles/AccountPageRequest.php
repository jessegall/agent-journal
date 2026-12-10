<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Profiles;

use App\Deprecated\Http\Requests\Web\TargetFormRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of one account's page: the account its address names, read beside the list or signed in again.
 *
 * @deprecated
 */
#[Scoped]
final class AccountPageRequest extends TargetFormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * An account's id is its route value in lower case.
     */
    protected function idOf(string $value): string
    {
        return strtolower($value);
    }

    protected function targetParameter(): string
    {
        return 'account';
    }
}
