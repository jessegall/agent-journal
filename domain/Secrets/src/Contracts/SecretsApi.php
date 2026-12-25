<?php

declare(strict_types=1);

namespace Domain\Secrets\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Options\Option;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Secrets;
use Domain\Secrets\SecretFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The saved secrets as other domains use them. A find gives them closed; ask only for those of the user the work is
 * for.
 *
 * @extends ResourceApi<SecretContract, SecretFilters>
 */
#[Scoped]
#[Bind(Secrets\SecretsApi::class)]
interface SecretsApi extends ResourceApi
{
    /**
     * The value itself, for a request the journal makes for the owner. It never goes to an agent or a page.
     *
     * @param  string  $token
     * @param  string  $ownerId
     * @return Option<string>
     *
     * @throws SecretUnreadable
     * @throws SecretServiceUnreachable
     */
    public function valueOf(string $token, string $ownerId): Option;
}
