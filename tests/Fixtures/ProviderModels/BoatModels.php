<?php

declare(strict_types=1);

namespace Tests\Fixtures\ProviderModels;

use App\Engine\Drivers\Accounts\Providers\ProviderModels;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use Override;

/**
 * A driver that has nothing but models: no sign-in and no files.
 */
final readonly class BoatModels extends ProviderModels
{
    public const string PROVIDER = 'boats';

    /**
     * @return self
     */
    public static function ofHarbour(): self
    {
        return new self(self::PROVIDER);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function all(): array
    {
        return BoatModel::cases();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function efforts(): array
    {
        return BoatEffort::cases();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function defaultEffort(): DriverEffort
    {
        return BoatEffort::Calm;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cheapest(): DriverModel
    {
        return BoatModel::Rowing;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function strong(): DriverModel
    {
        return BoatModel::Sailing;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function everyday(): DriverModel
    {
        return BoatModel::Rowing;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lowestEffort(): DriverEffort
    {
        return BoatEffort::Calm;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function needsCompactWindow(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function compactWindows(DriverModel $model): array
    {
        return $model === BoatModel::Sailing ? [100_000, 200_000] : [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function leveled(): array
    {
        return BoatModel::cases();
    }
}
