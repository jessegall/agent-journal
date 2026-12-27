<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where the branch is packed from.
 */
enum BundleSource: string
{
    use ComparesSelf;

    case Server = 'server';
    case Terminal = 'terminal';
    case Machine = 'machine';
    case Snapshot = 'snapshot';
    case Depot = 'depot';
    case SnapshotDepot = 'snapshot_depot';
    case Project = 'project';
    case ProjectReturn = 'project_return';

    /**
     * Whether the request brings work back from a running copy.
     */
    public function isReturn(): bool
    {
        return $this->is(self::Machine) || $this->is(self::Snapshot) || $this->is(self::ProjectReturn);
    }

    /**
     * Whether the requested commit already lives in the project's store.
     */
    public function isStored(): bool
    {
        return $this->is(self::Depot) || $this->is(self::SnapshotDepot);
    }

    /**
     * Whether the journal can pack the bundle without a terminal request.
     */
    public function canPackOnServer(): bool
    {
        return $this->is(self::Server) || $this->is(self::Project) || $this->isStored();
    }

    /**
     * Whether the transfer carries a separate bundle of selected ignored files.
     */
    public function sendsPrivateFiles(): bool
    {
        return $this->is(self::Snapshot) || (! $this->isReturn() && ! $this->isStored());
    }
}
