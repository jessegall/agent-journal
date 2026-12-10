<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Setup\Resolvers;

use App\Deprecated\Http\Data\AccountDraftData;
use App\Deprecated\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;

/**
 * What setup has been told of the first account in this browser so far; blank before the first step is sent.
 *
 * @extends PageDataResolver<AccountDraftData>
 */
#[Scoped]
final class AccountDraftDataResolver extends PageDataResolver
{
    public function __construct(private readonly Session $session) {}

    protected function resolveValue(): AccountDraftData
    {
        $kept = $this->session->get(AccountDraftData::SESSION_KEY);

        if (! is_array($kept)) {
            return AccountDraftData::blank();
        }

        return AccountDraftData::from($kept);
    }
}
