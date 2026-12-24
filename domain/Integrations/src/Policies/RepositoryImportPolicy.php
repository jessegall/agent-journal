<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Integrations\Models\RepositoryImport;

/**
 * Who may clone a repository again: whoever may use the account it comes with.
 */
final readonly class RepositoryImportPolicy
{
    public function __construct(private IntegrationAccountPolicy $accounts) {}

    /**
     * Whether the actor may start the import again.
     */
    public function update(Actor $actor, RepositoryImport $import): bool
    {
        return $this->accounts->use($actor, $import->getAccount());
    }
}
