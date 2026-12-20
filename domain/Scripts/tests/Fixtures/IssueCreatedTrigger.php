<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptTrigger;
use Override;

/**
 * An issue created in a connected workspace, for the workspaces.
 */
#[WordOf(WorkspaceWordsDomain::class, 'IssueCreated', IssuePayload::class)]
#[TriggeredBy(IssueCreated::class, 'Workspace')]
final readonly class IssueCreatedTrigger implements ScriptTrigger
{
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
