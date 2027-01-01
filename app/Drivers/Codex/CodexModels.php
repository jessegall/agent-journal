<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Drivers\Accounts\Providers\ProviderModels;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\Option;
use Illuminate\Container\Container;
use Override;

/**
 * The models of Codex.
 */
final readonly class CodexModels extends ProviderModels
{
    /**
     * The step between two sizes to choose from, in tokens.
     */
    private const int COMPACT_WINDOW_STEP = 100_000;

    /**
     * The most of a model's context, in percent, after which Codex compacts it; it leaves a larger size out without a word.
     */
    private const int COMPACTION_PERCENT_LIMIT = 90;

    /**
     * Prints the names of the models Codex offers, without those of a trial, each with the size of its context after it.
     */
    private const string LIST_MODELS = 'codex debug models | HOME=/dev/null jq -r \'.models[] | select(.visibility == "list")'
        .' | "\(.slug):\(.context_window // "")"\'';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function all(): array
    {
        return self::modelReader()->models();
    }

    /**
     * The model of the name, or the newest of its family for a name an earlier Codex had, such as one kept with an
     * agent.
     *
     * @param  string  $name
     * @return Option<DriverModel>
     */
    #[Override]
    public function find(string $name): Option
    {
        return self::modelReader()->find($name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reportedLabelOf(string $reported): Option
    {
        return ListedModel::named($reported)->map(static fn (ListedModel $model): string => $model->label());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listCommand(): array
    {
        return ['sh', '-c', self::LIST_MODELS];
    }

    /**
     * The models of the Codex agents run on now.
     */
    private static function modelReader(): ModelReader
    {
        return Container::getInstance()->make(ModelReader::class);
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
        return Model::Luna;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function strong(): DriverModel
    {
        return Model::Sol;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function everyday(): DriverModel
    {
        return Model::Terra;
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
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function compactWindows(DriverModel $model): array
    {
        $most = self::modelReader()->contextWindowOf($model->key())
            ->map(static fn (int $window): int => intdiv($window * self::COMPACTION_PERCENT_LIMIT, 100))
            ->getOrElse(0);

        if ($most < self::COMPACT_WINDOW_STEP) {
            return [];
        }

        return range(self::COMPACT_WINDOW_STEP, $most, self::COMPACT_WINDOW_STEP);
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
