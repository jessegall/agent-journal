<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use Domain\Scripts\Contracts\ScriptKeywordProvider;
use Domain\Scripts\Contracts\ScriptObjectProvider;
use App\Deprecated\Domains\Domain;

final class ScriptFixtureDomain extends Domain implements ScriptKeywordProvider, ScriptObjectProvider
{
    public function description(): string
    {
        return 'Script definitions for testing';
    }

    public function requires(): array
    {
        return [];
    }

    public function scriptObjects(): array
    {
        return [ExampleScriptObject::class];
    }

    public function scriptKeywords(): array
    {
        return [ExampleScriptKeyword::definition()];
    }
}
