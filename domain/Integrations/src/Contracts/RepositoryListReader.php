<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use App\Enums\Icon;
use Domain\Integrations\Dto\KeyPermit;

/**
 * A service that lists the repositories an account reads.
 */
interface RepositoryListReader extends VersionControl
{
    /**
     * The most repositories that are listed.
     */
    public const int COUNT_LIMIT = 1000;

    /**
     * The mark of a repository everybody reads.
     */
    public function icon(): Icon;

    /**
     * The repositories the account of the permit reads, the last changed first; refused when the service does not list
     * them. Each is named as a user reads it, with its server when that is not GitHub.
     *
     * @param  KeyPermit  $permit
     * @return list<array{full_name: string, private: bool, updated_at: string, can_push: bool}>
     */
    public function repositoriesOf(KeyPermit $permit): array;
}
