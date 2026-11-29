<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Models\Projects\ProjectImport;

/**
 * How an import reaches its repository, chosen explicitly by the owner: anonymously, or through one of their accounts.
 */
interface ImportAccess
{
    /**
     * Records the choice on a newly reserved import.
     */
    public function attachTo(ProjectImport $import): void;

    /**
     * Whether an import reserved earlier under the same key made the same choice.
     */
    public function matches(ProjectImport $import): bool;
}
