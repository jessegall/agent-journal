<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery;

use App\Http\Pages\PageObject;

/**
 * Declares its title on the page and leaves the response to JournalController::renderPage.
 */
final class DeclaredPage extends PageObject
{
    public function __construct(public readonly string $name) {}

    public function component(): string
    {
        return 'native/Declared';
    }

    protected function tabTitle(): string
    {
        return $this->name;
    }
}
