<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use App\Engine\Domains\Contracts\ExtensionProvider;
use App\Engine\Domains\DependencyDeclaration;
use Domain\Core\Actors\ActorsDomain;
use Override;
use Tests\Engine\Fixtures\CircleTestDomain;

/**
 * A test package from a third party: a type of actor with its recipient and scope, a trigger with its own event and
 * values, a keyword with its node and the comparison STARTS WITHOUT.
 */
final readonly class WorkspaceWordsDomain extends CircleTestDomain implements ExtensionProvider
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [ActorsDomain::class]);
    }

    #[Override]
    public function extensions(): array
    {
        return [WorkspaceRecipient::class, WorkspaceScope::class, IssueCreatedTrigger::class, NoteKeyword::class, StartsWithout::class];
    }
}
