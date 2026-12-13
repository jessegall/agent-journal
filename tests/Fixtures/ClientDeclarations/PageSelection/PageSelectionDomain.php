<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\PageSelection;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;

/**
 * A fixture domain for page props; the tests declare its pages and sections themselves.
 */
final class PageSelectionDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain whose pages test the page props.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
