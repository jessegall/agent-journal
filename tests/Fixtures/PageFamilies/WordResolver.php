<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * Gives one word.
 *
 * @implements PageResolver<string>
 */
final readonly class WordResolver implements PageResolver
{
    #[Override]
    public function resolve(): string
    {
        return 'word';
    }
}
