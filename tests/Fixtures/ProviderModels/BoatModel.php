<?php

declare(strict_types=1);

namespace Tests\Fixtures\ProviderModels;

use App\Engine\Drivers\Contracts\DriverModel;
use Override;

/**
 * The models of a driver that has nothing but models.
 */
enum BoatModel: string implements DriverModel
{
    case Rowing = 'rowing';
    case Sailing = 'sailing';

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
        return "The {$this->value} boat";
    }
}
