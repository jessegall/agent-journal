<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Domains\Contracts\ExtensionProvider;

/**
 * A second domain that names a word the first names too.
 */
final readonly class OrchardDomain implements ExtensionProvider
{
    public function extensions(): array
    {
        return [SharedKeyword::class];
    }
}
