<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Scripting\Contracts\ScriptKeywordProvider;
use App\Engine\Scripting\Contracts\ScriptTriggerProvider;
use Override;

/**
 * A test domain that adds one script word and one trigger.
 */
final readonly class EchoWordsDomain extends CircleTestDomain implements ScriptKeywordProvider, ScriptTriggerProvider
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    #[Override]
    public function scriptKeywords(): array
    {
        return [
            EchoKeyword::class,
        ];
    }

    #[Override]
    public function scriptTriggers(): array
    {
        return [
            EchoMessageCreatedTrigger::class,
        ];
    }
}
