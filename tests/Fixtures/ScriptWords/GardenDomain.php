<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Scripting\Contracts\ScriptKeywordProvider;
use App\Engine\Scripting\Contracts\ScriptTriggerProvider;

/**
 * A domain that names its words.
 */
final readonly class GardenDomain implements ScriptKeywordProvider, ScriptTriggerProvider
{
    public function scriptKeywords(): array
    {
        return [
            ShoutKeyword::class,
            SharedKeyword::class,
        ];
    }

    public function scriptTriggers(): array
    {
        return [
            WeatherTrigger::class,
        ];
    }
}
