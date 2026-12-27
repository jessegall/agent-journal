<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Drivers\Accounts;
use App\Engine\Drivers\Accounts\AccountFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The way into the accounts from outside the engine.
 *
 * @extends ResourceApi<AccountContract, AccountFilters>
 */
#[Scoped]
#[Bind(Accounts\AccountsApi::class)]
interface AccountsApi extends ResourceApi {}
