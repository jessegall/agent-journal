<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use Override;

/**
 * A domain of the circle tests that registers nothing but the domains it requires.
 */
#[Registers]
abstract readonly class CircleTestDomain implements Domain
{
    /**
     * The class name of the fixture.
     */
    #[Override]
    public function title(): string
    {
        return class_basename(static::class);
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
