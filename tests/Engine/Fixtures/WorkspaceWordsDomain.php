<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Scripting\Contracts\ScriptComparisonProvider;
use App\Engine\Scripting\Contracts\ScriptKeywordProvider;
use App\Engine\Scripting\Contracts\ScriptRecipientProvider;
use App\Engine\Scripting\Contracts\ScriptScopeProvider;
use App\Engine\Scripting\Contracts\ScriptTriggerProvider;
use Domain\Core\Actors\ActorsDomain;
use Override;

/**
 * A test package from a third party: a type of actor with its recipient and scope, a trigger with its own event and
 * values, a keyword with its node and the comparison STARTS WITHOUT.
 */
final readonly class WorkspaceWordsDomain extends CircleTestDomain implements ScriptComparisonProvider, ScriptKeywordProvider, ScriptRecipientProvider, ScriptScopeProvider, ScriptTriggerProvider
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [ActorsDomain::class]);
    }

    #[Override]
    public function scriptRecipients(): array
    {
        return [
            WorkspaceRecipient::class,
        ];
    }

    #[Override]
    public function scriptScopes(): array
    {
        return [
            WorkspaceScope::class,
        ];
    }

    #[Override]
    public function scriptTriggers(): array
    {
        return [
            IssueCreatedTrigger::class,
        ];
    }

    #[Override]
    public function scriptKeywords(): array
    {
        return [
            NoteKeyword::class,
        ];
    }

    #[Override]
    public function scriptComparisons(): array
    {
        return [
            StartsWithout::class,
        ];
    }
}
