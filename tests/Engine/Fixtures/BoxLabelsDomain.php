<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Override;

/**
 * A test domain that requires the test domain and offers names of actors, of which it has none.
 */
#[Registers]
final readonly class BoxLabelsDomain implements Domain
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return 'Box labels';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return '';
    }

    /**
     * The labels need the boxes they name.
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [TestDomain::class],
        );
    }

    /**
     * No listeners.
     */
    #[Override]
    public function listeners(): array
    {
        return [];
    }

    /**
     * The test domain's migrations folder.
     */
    #[Override]
    public function migrations(): string
    {
        return __DIR__.'/migrations';
    }

    /**
     * No routes.
     */
    #[Override]
    public function routes(): array
    {
        return [];
    }

    /**
     * No settings.
     */
    #[Override]
    public function settings(): array
    {
        return [];
    }

    /**
     * No page in the side navigation.
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
