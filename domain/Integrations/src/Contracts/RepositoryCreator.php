<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use Domain\Integrations\Dto\KeyPermit;

/**
 * A service the journal can make a new repository at.
 */
interface RepositoryCreator extends VersionControl
{
    /**
     * Makes an empty repository of the name for the account of the permit and gives its path at the service; refused when
     * the name is taken, and when the key may not make one.
     */
    public function createRepository(KeyPermit $permit, string $name, bool $isPrivate): string;
}
