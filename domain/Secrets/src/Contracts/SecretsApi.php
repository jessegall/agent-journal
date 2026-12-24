<?php

declare(strict_types=1);

namespace Domain\Secrets\Contracts;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Secrets;
use Illuminate\Container\Attributes\Bind;

/**
 * The saved secrets of a user as other domains use them: by the token that stands for one, and only for its owner.
 */
#[Bind(Secrets\SecretsApi::class)]
interface SecretsApi extends DomainApi
{
    /**
     * The secret the token stands for; none when it is gone, or belongs to someone else.
     *
     * @param  string  $token
     * @param  string  $ownerId
     * @return Option<SecretContract>
     */
    public function findOwned(string $token, string $ownerId): Option;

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
