<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Scripting\Contracts\ScriptKeywordProvider;
use Override;

/**
 * A test domain that adds one script word.
 */
final readonly class EchoWordsDomain extends CircleTestDomain implements ScriptKeywordProvider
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
}
