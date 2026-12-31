<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Triggers\Contracts\TargetedTrigger;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Data\UnavailableConditionData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Makes conditions from the rows they are saved and sent as, the one place that reads such a row by name.
 */
#[Scoped]
final readonly class TriggerConditionFactory
{
    /**
     * The most conditions one list holds.
     */
    public const int MOST_ROWS = 32;

    public function __construct(private TriggerRegistry $triggers, private DataConfig $config) {}

    /**
     * The condition of a saved row; unavailable, and kept as it was, when no running domain gives its trigger.
     *
     * @param  array<string, mixed>  $row
     * @return TriggerConditionData
     */
    public function saved(array $row): TriggerConditionData
    {
        $key = (string) Arr::get($row, 'key');

        return $this->triggers->conditionOf($key)
            ->map(static fn (string $class): TriggerConditionData => $class::from($row))
            ->getOrCall(static fn (): UnavailableConditionData => new UnavailableConditionData($key, $row));
    }

    /**
     * Refuses a list of more rows than a list holds.
     *
     * @param  int  $rows
     *
     * @throws ValidationException
     */
    public function assertNotTooMany(int $rows): void
    {
        if ($rows > self::MOST_ROWS) {
            throw self::refusal('triggers', 'too_many_rows');
        }
    }

    /**
     * The condition of a new row, refused when it has no trigger, a field it has not, a value that does not fit or a
     * target the actor may not choose.
     *
     * @param  array<string, mixed>  $row
     * @param  Actor  $actor
     * @return TriggerConditionData
     *
     * @throws ValidationException
     */
    public function checkedRow(array $row, Actor $actor): TriggerConditionData
    {
        $key = (string) Arr::get($row, 'key');

        if (! $this->triggers->happensToAgent($key)) {
            throw self::refusal('triggers', 'unknown');
        }

        $class = $this->triggers->conditionOf($key)->getOrThrow(self::refusal('triggers', 'unknown'));

        $fields = $this->config->getDataClass($class)->properties
            ->map(static fn (DataProperty $property): string => $property->name)
            ->all();

        if (array_diff_key($row, array_flip($fields)) !== []) {
            throw self::refusal('triggers', 'unknown_field');
        }

        $condition = $class::validateAndCreate($row);

        foreach ($this->triggers->find($key) as $trigger) {
            if ($trigger instanceof TargetedTrigger && ! $trigger->isChoosableBy($actor, $condition)) {
                throw self::refusal('triggers', 'unknown_target');
            }
        }

        return $condition;
    }

    /**
     * The refusal of the value under its name.
     */
    private static function refusal(string $name, string $reason): ValidationException
    {
        return ValidationException::withMessages([$name => __("core.triggers.refused.{$reason}")]);
    }
}
