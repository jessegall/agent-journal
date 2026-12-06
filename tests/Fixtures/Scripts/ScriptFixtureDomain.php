<?php

declare(strict_types=1);

namespace Tests\Fixtures\Scripts;

use App\Scripts\Contracts\ScriptKeywordProvider;
use App\Scripts\Contracts\ScriptObjectProvider;
use App\Domains\Domain;
use App\Support\NamespaceExports;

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

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()->build();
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
