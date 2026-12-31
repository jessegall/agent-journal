<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Providers;

use App\Engine\Drivers\Accounts\Exceptions\DriverSettingRefused;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\EffortLevel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;

/**
 * The models of a provider, how hard each can think and how much it remembers before it is compacted.
 */
abstract readonly class ProviderModels
{
    /**
     * @param  string  $provider  the key of the provider
     */
    public function __construct(protected string $provider) {}

    /**
     * The models an agent on the provider may run, the default first.
     *
     * @return list<DriverModel>
     */
    abstract public function all(): array;

    /**
     * The models that have a level a user can change, the default first.
     *
     * @return list<DriverModel>
     */
    abstract public function leveled(): array;

    /**
     * The command that prints the names of the models the driver in an image runs, one on each line; nothing for a
     * driver whose names always pick the newest version.
     *
     * @return list<string>
     */
    public function listCommand(): array
    {
        return [];
    }

    /**
     * How hard an agent on the provider may think, from the least to the most.
     *
     * @return list<DriverEffort>
     */
    abstract public function efforts(): array;

    /**
     * The effort an agent on the provider starts on when none is chosen.
     */
    abstract public function defaultEffort(): DriverEffort;

    /**
     * The provider's cheapest model, for a short job such as drafting a form.
     */
    abstract public function cheapest(): DriverModel;

    /**
     * The provider's model for work that needs judgement, such as leading the work or reviewing a change.
     */
    abstract public function strong(): DriverModel;

    /**
     * The provider's model for everyday work, such as finding something out.
     */
    abstract public function everyday(): DriverModel;

    /**
     * The model a new chat in a terminal starts on when none is chosen.
     */
    public function terminalStart(): DriverModel
    {
        return $this->all()[0];
    }

    /**
     * The least the provider's agent may think.
     */
    abstract public function lowestEffort(): DriverEffort;

    /**
     * Whether its driver must be told at the start after how many tokens to compact, as it never says so in its hooks.
     */
    abstract public function needsCompactWindow(): bool;

    /**
     * After how many tokens its driver can compact the context of the model, the smallest first; nothing when that is not
     * known.
     *
     * @param  DriverModel  $model
     * @return list<int>
     */
    abstract public function compactWindows(DriverModel $model): array;

    /**
     * The size the driver works with for the chosen one: the largest it takes in place of one that is too large for the
     * model.
     */
    final public function fittingCompactWindow(DriverModel $model, int $chosen): int
    {
        $windows = $this->compactWindows($model);

        if ($windows === []) {
            return $chosen;
        }

        return min($chosen, max($windows));
    }

    /**
     * The model that does here what the model of the other provider does there: the strong one, the cheapest, or else
     * the everyday one.
     */
    final public function counterpartOf(self $other, string $model): DriverModel
    {
        return match ($other->currentNameOf($model)) {
            $other->strong()->key() => $this->strong(),
            $other->cheapest()->key() => $this->cheapest(),
            default => $this->everyday(),
        };
    }

    /**
     * The other models of the provider to go on with when this one does not answer: those less strong, the strongest
     * first, and then the stronger ones, the least strong first.
     *
     * @param  DriverModel  $model
     * @param  Settings  $settings
     * @return list<DriverModel>
     */
    final public function besides(DriverModel $model, Settings $settings): array
    {
        $strengthOf = static fn (DriverModel $one): array => [$one->reach($settings), $one->level($settings)];
        $isStronger = static fn (DriverModel $one): bool => $strengthOf($one) > $strengthOf($model);

        [$stronger, $weaker] = collect($this->all())
            ->keyBy(static fn (DriverModel $one): string => $one->key())
            ->except($model->key())
            ->sortBy($strengthOf)
            ->partition($isStronger)
            ->all();

        return [...$weaker->reverse()->values()->all(), ...$stronger->values()->all()];
    }

    /**
     * The names of the other models to go on with when this one does not answer, in that order.
     *
     * @param  DriverModel  $model
     * @param  Settings  $settings
     * @return list<string>
     */
    final public function keysBesides(DriverModel $model, Settings $settings): array
    {
        return array_map(static fn (DriverModel $one): string => $one->key(), $this->besides($model, $settings));
    }

    /**
     * The provider's effort of the level, or the nearest it has.
     */
    final public function nearestEffortOf(string $level): DriverEffort
    {
        $efforts = $this->efforts();
        $wanted = self::rankOf($level);

        usort($efforts, static fn (DriverEffort $a, DriverEffort $b): int => (
            abs(self::rankOf($a->key()) - $wanted) <=> abs(self::rankOf($b->key()) - $wanted)
        ));

        return $efforts[0];
    }

    /**
     * The name of the effort an agent on the provider starts on when none is chosen.
     */
    final public function defaultEffortKey(): string
    {
        return $this->defaultEffort()->key();
    }

    /**
     * The name of the model a new chat in a terminal starts on when none is chosen.
     */
    final public function terminalStartKey(): string
    {
        return $this->terminalStart()->key();
    }

    /**
     * The name of the provider's model for everyday work.
     */
    final public function everydayKey(): string
    {
        return $this->everyday()->key();
    }

    /**
     * The name of the provider's effort of the level, or of the nearest it has.
     */
    final public function nearestEffortKeyOf(string $level): string
    {
        return $this->nearestEffortOf($level)->key();
    }

    /**
     * The name of the model that does here what the model of the other provider does there.
     */
    final public function counterpartKeyOf(self $other, string $model): string
    {
        return $this->counterpartOf($other, $model)->key();
    }

    /**
     * Where the level stands among all levels, the least first; the usual one for a level nobody has.
     */
    private static function rankOf(string $level): int
    {
        $known = EffortLevel::tryFrom($level) ?? EffortLevel::Medium;

        return (int) array_search($known, EffortLevel::cases(), true);
    }

    /**
     * The names of the provider's models, the default first.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_map(static fn (DriverModel $model): string => $model->key(), $this->all());
    }

    /**
     * The names of the provider's efforts, from the least to the most.
     *
     * @return list<string>
     */
    public function effortKeys(): array
    {
        return array_map(static fn (DriverEffort $effort): string => $effort->key(), $this->efforts());
    }

    /**
     * Whether the provider has a model of the name.
     */
    final public function has(string $model): bool
    {
        return $this->find($model)->isDefined();
    }

    /**
     * Whether the provider has the model and the effort.
     */
    final public function offers(string $model, string $effort): bool
    {
        return $this->has($model) && in_array($effort, $this->effortKeys(), true);
    }

    /**
     * What the model of the name is called; the name itself for a model the provider no longer has.
     */
    final public function labelOf(string $name): string
    {
        return $this->find($name)->map(static fn (DriverModel $model): string => $model->label())->getOrElse($name);
    }

    /**
     * What the effort of the name is called; the name itself for an effort the provider no longer has.
     */
    final public function effortLabelOf(string $name): string
    {
        $effort = array_find($this->efforts(), static fn (DriverEffort $known): bool => $known->key() === $name);

        return $effort?->label() ?? $name;
    }

    /**
     * The provider's model of the name; refused when the provider runs no model of that name.
     */
    public function modelOf(string $name): DriverModel
    {
        return $this->find($name)->getOrThrow(DriverSettingRefused::modelUnknown($this->provider, $name));
    }

    /**
     * The provider's model of the name; none when it runs no model of that name.
     *
     * @param  string  $name
     * @return Option<DriverModel>
     */
    public function find(string $name): Option
    {
        return Option::fromValue(
            array_find($this->all(), static fn (DriverModel $known): bool => $known->key() === $name),
        );
    }

    /**
     * The name the model has today: that of the newest of its family for an earlier one, and the name itself for a model
     * the provider does not offer.
     */
    public function currentNameOf(string $name): string
    {
        return $this->find($name)->map(static fn (DriverModel $model): string => $model->key())->getOrElse($name);
    }

    /**
     * The provider's model a driver reports to run on; none for one the provider does not offer.
     *
     * @param  string  $reported
     * @return Option<DriverModel>
     */
    public function reportedAs(string $reported): Option
    {
        return $this->find($reported);
    }

    /**
     * What a screen calls the model a driver says it works on, with its version; none for a name that cannot be read.
     *
     * @param  string  $reported
     * @return Option<string>
     */
    public function reportedLabelOf(string $reported): Option
    {
        return new None();
    }

    /**
     * The effort a driver of the provider reports itself on; none when the provider does not know it.
     *
     * @param  string  $reported
     * @return Option<DriverEffort>
     */
    public function effortReportedAs(string $reported): Option
    {
        return Option::fromValue(array_find($this->efforts(), self::isKnownAs(?, $reported)));
    }

    /**
     * The provider's effort of the name; refused when the provider has no effort of that name.
     */
    public function effortOf(string $name): DriverEffort
    {
        return $this->effortReportedAs($name)->getOrThrow(DriverSettingRefused::effortUnknown($this->provider, $name));
    }

    /**
     * Whether a driver reports the effort by the word.
     */
    private static function isKnownAs(DriverEffort $known, string $reported): bool
    {
        return $known->key() === $reported;
    }
}
