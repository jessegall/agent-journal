<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Scripting\Contracts\ScriptKeywordProvider;

/**
 * A domain that names its words.
 */
final readonly class GardenDomain implements ScriptKeywordProvider
{
    public function scriptKeywords(): array
    {
        return [
            ShoutKeyword::class,
            SharedKeyword::class,
        ];
    }
}
