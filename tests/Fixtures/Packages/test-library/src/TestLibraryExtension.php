<?php

declare(strict_types=1);

namespace TestLibrary;

use App\Engine\Domains\Contracts\Extension;
use Override;
use TestLibrary\Loans\LoansDomain;
use TestLibrary\Shelves\ShelvesDomain;

/**
 * Shelves and the books lent from them.
 */
final class TestLibraryExtension implements Extension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('test_library_shelves.extension.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function domains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class];
    }
}
