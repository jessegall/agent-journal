<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Drivers\Accounts\Providers\ProviderModels;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\Option;
use Override;

/**
 * The models of Claude.
 */
final readonly class ClaudeModels extends ProviderModels
{
    /**
     * The sizes Claude Code itself offers, in tokens.
     */
    private const array COMPACT_WINDOWS = [400_000, 500_000, 600_000, 700_000, 800_000, 900_000, 1_000_000];

    /**
     * {@inheritDoc}
     *
     * Claude reports the whole name of a version, such as claude-opus-5-5, of which the journal names the family.
     */
    #[Override]
    public function reportedAs(string $reported): Option
    {
        return Option::fromValue(
            array_find(Model::cases(), static fn (Model $known): bool => str_contains($reported, $known->value)),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function all(): array
    {
        return Model::cases();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function efforts(): array
    {
        return Effort::cases();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function defaultEffort(): DriverEffort
    {
        return Effort::Medium;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cheapest(): DriverModel
    {
        return Model::Haiku;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function strong(): DriverModel
    {
        return Model::Opus;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function everyday(): DriverModel
    {
        return Model::Sonnet;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lowestEffort(): DriverEffort
    {
        return Effort::Low;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function needsCompactWindow(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function compactWindows(DriverModel $model): array
    {
        return self::COMPACT_WINDOWS;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function leveled(): array
    {
        return Model::cases();
    }
}
