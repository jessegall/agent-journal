<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Drivers\Accounts\Providers\ProviderModels;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;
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
     * A whole name of a version: the family, the version in one or two numbers, then maybe a date or a window.
     */
    private const string WHOLE_NAME = '/(?:^|\.)claude-([a-z]+)-(\d{1,2})(?:-(\d{1,2}))?(?:-\d{8})?(?:-v\d+(?::\d+)?)?(?:\[[^\]]*\])?$/';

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
     *
     * The family and version of a whole name, such as Sonnet 5.6 of claude-sonnet-5-6, also of a family the journal does
     * not know; a date or a window behind it is left out.
     */
    #[Override]
    public function reportedLabelOf(string $reported): Option
    {
        if (preg_match(self::WHOLE_NAME, $reported, $matched) !== 1) {
            return new None();
        }

        $version = implode('.', array_filter(array_slice($matched, 2), is_numeric(...)));

        return new Some(Str::ucfirst($matched[1]).' '.$version);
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
    public function terminalStart(): DriverModel
    {
        return $this->strong();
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
