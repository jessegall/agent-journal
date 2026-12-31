<?php

declare(strict_types=1);

namespace Domain\Skills\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Attributes\RawData;
use App\Engine\Options\Option;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\TriggerConditionFactory;
use Domain\Skills\Dto\SavedTrigger;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * The rows a skill saves its conditions in: a condition, with the agent it holds for and whether the journal ships it.
 */
#[Scoped]
#[RawData('rows of conditions, checked by TriggerConditionFactory before they are saved')]
final readonly class SkillTriggerRows
{
    /**
     * The name of the one agent a row holds for.
     */
    private const string ONLY_FOR = 'onlyFor';

    /**
     * The name of the mark of a row the journal ships.
     */
    private const string BUILT_IN = 'builtIn';

    public function __construct(private TriggerConditionFactory $conditions) {}

    /**
     * The row the journal ships a condition as.
     *
     * @param  TriggerConditionData  $condition
     * @return array<string, mixed>
     */
    public function shippedRowOf(TriggerConditionData $condition): array
    {
        return [
            ...self::rowOf($condition),
            self::BUILT_IN => true,
        ];
    }

    /**
     * The saved rows as their conditions.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<SavedTrigger>
     */
    public function read(array $rows): array
    {
        return array_map($this->readRow(...), $rows);
    }

    /**
     * The rows without those the journal ships.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public function ownRowsOf(array $rows): array
    {
        return array_values(array_filter($rows, static fn (array $row): bool => ! Arr::has($row, self::BUILT_IN)));
    }

    /**
     * The rows to save when the actor sends a new list. A user replaces every row. An agent replaces the rows that hold
     * for itself and leaves the others. A row a user sends as it is saved or shipped stays as it is.
     *
     * @param  Actor  $actor
     * @param  list<array<string, mixed>>  $saved
     * @param  list<array<string, mixed>>  $sent
     * @param  list<array<string, mixed>>  $shipped  the rows this version ships the skill with
     * @return list<array<string, mixed>>
     *
     * @throws ValidationException
     */
    public function replaced(Actor $actor, array $saved, array $sent, array $shipped = []): array
    {
        $this->conditions->assertNotTooMany(count($sent));

        if (new UserActorType()->includes($actor)) {
            return array_map($this->rowOfUser(?, [...$saved, ...$shipped], $actor), $sent);
        }

        $actorId = $actor->actorId();
        $others = array_values(array_filter($saved, static fn (array $row): bool => ! self::holdsFor($row, $actorId)));
        $own = array_values(array_filter($saved, static fn (array $row): bool => self::holdsFor($row, $actorId)));
        $added = array_values(array_filter($sent, static fn (array $row): bool => ! in_array($row, $others)));

        return [...$others, ...array_map($this->rowOfAgent(?, $own, $actor), $added)];
    }

    /**
     * The row a user sends: a saved one as it was, any other checked, kept for the agent it names.
     *
     * @param  array<string, mixed>  $row
     * @param  list<array<string, mixed>>  $saved
     * @param  Actor  $actor
     * @return array<string, mixed>
     */
    private function rowOfUser(array $row, array $saved, Actor $actor): array
    {
        if (in_array($row, $saved)) {
            return $row;
        }

        $checked = $this->checkedRow(Arr::except($row, [self::ONLY_FOR, self::BUILT_IN]), $actor);

        return [...$checked, ...Arr::only($row, [self::ONLY_FOR])];
    }

    /**
     * The row an agent sends: one of its own as it was, any other checked, and held for the agent.
     *
     * @param  array<string, mixed>  $row
     * @param  list<array<string, mixed>>  $own
     * @param  Actor  $actor
     * @return array<string, mixed>
     */
    private function rowOfAgent(array $row, array $own, Actor $actor): array
    {
        $actorId = $actor->actorId();

        $held = [
            ...$row,
            self::ONLY_FOR => $actorId,
        ];

        if (in_array($held, $own)) {
            return $held;
        }

        return [
            ...$this->checkedRow($row, $actor),
            self::ONLY_FOR => $actorId,
        ];
    }

    /**
     * The row of a new condition, checked by its class.
     *
     * @param  array<string, mixed>  $row
     * @param  Actor  $actor
     * @return array<string, mixed>
     */
    private function checkedRow(array $row, Actor $actor): array
    {
        return self::rowOf($this->conditions->checkedRow($row, $actor));
    }

    /**
     * The row a condition is saved as, without what it leaves out.
     *
     * @param  TriggerConditionData  $condition
     * @return array<string, mixed>
     */
    private static function rowOf(TriggerConditionData $condition): array
    {
        $row = json_decode($condition->toJson(), true, flags: JSON_THROW_ON_ERROR);

        return array_filter($row, static fn (mixed $value): bool => $value !== null);
    }

    /**
     * The saved row as its condition.
     *
     * @param  array<string, mixed>  $row
     * @return SavedTrigger
     */
    private function readRow(array $row): SavedTrigger
    {
        return new SavedTrigger(
            $this->conditions->saved($row),
            Option::fromArraysValue($row, self::ONLY_FOR),
            Arr::has($row, self::BUILT_IN),
            $row,
        );
    }

    /**
     * Whether the row holds for that agent alone.
     *
     * @param  array<string, mixed>  $row
     * @param  string  $actorId
     * @return bool
     */
    private static function holdsFor(array $row, string $actorId): bool
    {
        return Arr::get($row, self::ONLY_FOR) === $actorId;
    }
}
