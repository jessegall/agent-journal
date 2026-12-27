<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use Domain\Integrations\Dto\KeyPermit;

/**
 * A service that also makes a repository in a group of several users, such as GitLab.
 */
interface GroupRepositoryCreator extends RepositoryCreator
{
    /**
     * Makes an empty repository of the name in the group and gives its path at the service; refused when the name is
     * taken there, and when the user of the key may not make one in it.
     */
    public function createRepositoryIn(KeyPermit $permit, string $group, string $name, bool $isPrivate): string;
}
