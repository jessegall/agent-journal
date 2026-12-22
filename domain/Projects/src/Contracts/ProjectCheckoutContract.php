<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;

/**
 * The folder of a project an agent works in, as other domains get it.
 */
interface ProjectCheckoutContract extends ApiRecord
{
    /**
     * Whether its agent only reads the files.
     */
    public bool $isReadOnly { get; }

    /**
     * Whether it is the project's own folder, not a copy of it.
     */
    public function isProjectFolder(): bool;

    /**
     * What a user calls it: the branch it stands on, or what it is while no branch is known.
     */
    public function label(): string;
}
