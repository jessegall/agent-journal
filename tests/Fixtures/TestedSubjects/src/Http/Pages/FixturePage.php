<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\src\Http\Pages;

use App\Http\Pages\PageObject;
use Override;

/**
 * A page of the fixture domain.
 */
final class FixturePage extends PageObject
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
