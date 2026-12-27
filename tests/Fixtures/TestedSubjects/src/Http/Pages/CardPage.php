<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\src\Http\Pages;

use App\Http\Pages\PageObject;
use Override;

/**
 * A page its test reads through a helper.
 */
final class CardPage extends PageObject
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
