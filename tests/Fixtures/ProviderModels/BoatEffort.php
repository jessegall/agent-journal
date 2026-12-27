<?php

declare(strict_types=1);

namespace Tests\Fixtures\ProviderModels;

use App\Engine\Drivers\Contracts\DriverEffort;
use Override;

/**
 * The efforts of a driver that has nothing but models.
 */
enum BoatEffort: string implements DriverEffort
{
    case Calm = 'calm';
    case Storm = 'storm';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return "A {$this->value}";
    }
}
