<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\src\Http\Pages;

use App\Http\Pages\PageObject;
use Override;

/**
 * A page whose test never reads it.
 */
final class UnreadPage extends PageObject
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'fixture/Index';
    }
}
