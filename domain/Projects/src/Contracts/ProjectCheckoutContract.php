<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ProjectCheckoutStatus;

/**
 * The folder of a project an agent works in, as other domains get it.
 */
interface ProjectCheckoutContract extends ApiRecord
{
    public string $projectId { get; }

    /**
     * @var Option<string>
     */
    public Option $branch { get; }

    public ProjectCheckoutStatus $status { get; }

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
