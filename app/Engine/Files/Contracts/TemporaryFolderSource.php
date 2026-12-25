<?php

declare(strict_types=1);

namespace App\Engine\Files\Contracts;

use App\Engine\Files\Dto\TemporaryFolder;

/**
 * Makes folders it removes itself once it is done. When the journal is stopped before that, they go once their time is
 * over: list the class under the extensions of its domain.
 */
interface TemporaryFolderSource
{
    /**
     * Where it makes them, and how long one may still be in use.
     *
     * @return list<TemporaryFolder>
     */
    public function temporaryFolders(): array;
}
