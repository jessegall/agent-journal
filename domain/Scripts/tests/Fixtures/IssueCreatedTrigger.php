<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Contracts\ScriptTrigger;
use Override;

/**
 * An issue created in a connected workspace, for the workspaces.
 */
final readonly class IssueCreatedTrigger implements ScriptTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'IssueCreated';
    }

    #[Override]
    public static function domain(): string
    {
        return WorkspaceWordsDomain::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return IssueCreated::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return ['Workspace'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return IssuePayload::class;
    }

    /**
     * @param  IssueCreated  $occurrence
     * @return Option
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        return new Some(new IssuePayload($occurrence->issueId, $occurrence->title));
    }
}
