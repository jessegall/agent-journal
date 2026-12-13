<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Scripting\Contracts\ScriptKeywordProvider;

/**
 * A second domain that names a word the first names too.
 */
final readonly class OrchardDomain implements ScriptKeywordProvider
{
    public function scriptKeywords(): array
    {
        return [
            SharedKeyword::class,
        ];
    }
}
