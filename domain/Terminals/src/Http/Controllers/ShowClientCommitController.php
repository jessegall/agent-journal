<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Updates\UpdateFolder;
use Domain\Terminals\Data\ClientCommitData;

/**
 * Answers the commit the journal runs, so the journal command can renew its own files when they are older.
 */
final readonly class ShowClientCommitController
{
    public function __construct(private UpdateFolder $updates) {}

    /**
     * The installed commit; empty while the journal does not know it.
     */
    public function __invoke(): ClientCommitData
    {
        return ClientCommitData::from(['commit' => $this->updates->status()->installed->getOrElse('')]);
    }
}
