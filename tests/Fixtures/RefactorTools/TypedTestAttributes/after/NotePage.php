<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TypedTestAttributes;

use App\Http\Pages\PageObject;
use Override;

/**
 * A page a test names with the engine's general attribute.
 */
final class NotePage extends PageObject
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'notes/Index';
    }
}
