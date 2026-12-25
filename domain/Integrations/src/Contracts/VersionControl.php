<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use App\Engine\Options\Option;
use Domain\Integrations\Dto\GitLogin;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\RepositoryRights;
use SensitiveParameter;

/**
 * A service that keeps Git repositories, which an account signs in to.
 */
interface VersionControl
{
    /**
     * The short name an account keeps it under, which never changes.
     */
    public function key(): string;

    /**
     * What Git signs in with for the account of the permit, whose key this is.
     */
    public function loginWith(KeyPermit $permit, #[SensitiveParameter] string $key): GitLogin;

    /**
     * What the account of the permit may do with the repository; none when the service does not show it to that account.
     *
     * @param  KeyPermit  $permit
     * @param  RepositoryAddress  $address
     * @return Option<RepositoryRights>
     */
    public function rightsOf(KeyPermit $permit, RepositoryAddress $address): Option;
}
