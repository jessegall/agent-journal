<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\SequentialRecord;
use App\Engine\Domains\DomainModel;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\RecordNumberUnknown;
use App\Engine\Records\Exceptions\RecordTypeUnknown;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use Override;

/**
 * The record types the listed domains offer, by the short name of each: Laravel's enforced morph map, filled by the
 * engine's service provider from each domain's recordTypes().
 */
final readonly class RecordTypeRegistry implements Contracts\RecordTypeRegistry
{
    /**
     * The scope every numbered record takes from MatchesNumber.
     */
    private const string NUMBER_SCOPE = 'withNumber';

    /**
     * The type name that stands for the record's class.
     */
    public function typeOf(RootModel $record): string
    {
        return $record->getMorphClass();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classOf(string $type): string
    {
        return $this->findClassOf($type)->getOrThrow(RecordTypeUnknown::for($type));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findClassOf(string $type): Option
    {
        return Option::fromValue(Relation::getMorphedModel($type))->flatMap(self::rootModelOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findRecord(RecordReference $reference): Option
    {
        return Option::fromValue(array_first($this->findRecords([$reference])));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findRecords(array $references): array
    {
        $records = $this->recordsByReference($references);
        $found = [];

        foreach ($references as $reference) {
            array_push($found, ...Option::fromArraysValue($records, $reference->toText()));
        }

        return $found;
    }

    /**
     * The records the references name, each by its reference as text, read once per type.
     *
     * @param  list<RecordReference>  $references
     * @return array<string, RootModel>
     */
    private function recordsByReference(array $references): array
    {
        $idsByType = [];
        $records = [];

        foreach ($references as $reference) {
            $idsByType[$reference->type][] = $reference->id;
        }

        foreach ($idsByType as $type => $ids) {
            $records += $this->recordsOfType($type, $ids);
        }

        return $records;
    }

    /**
     * The records of one type with the ids, each by its reference as text; none for a type no domain offers.
     *
     * @param  string  $type
     * @param  list<string>  $ids
     * @return array<string, RootModel>
     */
    private function recordsOfType(string $type, array $ids): array
    {
        $records = [];

        foreach ($this->findClassOf($type) as $class) {
            foreach ($class::offeredQuery()->findMany($ids) as $record) {
                $records[RecordReference::of($record)->toText()] = $record;
            }
        }

        return $records;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function referenceOf(string $text): RecordReference
    {
        $reference = RecordReference::fromText($text);

        if (! ctype_digit($reference->id)) {
            return $reference;
        }

        $record = $this->recordNumbered($reference->type, $reference->id);

        return RecordReference::of($record);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function idOf(string $class, string|int $given): string
    {
        $type = (string) Relation::getMorphAlias($class);
        $named = Str::chopStart((string) $given, "{$type}:");

        if (! self::isNumberOf($class, $named)) {
            return $named;
        }

        return (string) $this->recordNumbered($type, $named)->getKey();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdOf(string|int $given): string
    {
        foreach ($this->actorClasses() as $class) {
            $recordId = $this->idOf($class, $given);

            foreach ($class::offeredQuery()->whereKey($recordId)->option() as $record) {
                return $record->actorId();
            }
        }

        return (string) $given;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function childIdOf(string $class, string $rootId, string|int $given): string
    {
        if (! self::isNumberOf($class, $given)) {
            return (string) $given;
        }

        $rootClass = $this->classOf($class::rootType());
        $roots = $rootClass::offeredQuery()->whereKey($rootId);
        $children = $class::queryUnder($roots);
        $type = Str::snake(class_basename($class));

        return (string) self::numberedIn($children, $type, $given)->getKey();
    }

    /**
     * The classes of records that are actors, such as an agent.
     *
     * @return list<class-string<RootModel&Actor>>
     */
    private function actorClasses(): array
    {
        return array_values(array_filter(Relation::morphMap(), self::isActorClass(...)));
    }

    /**
     * Whether the records of the class are actors.
     *
     * @phpstan-assert-if-true class-string<RootModel&Actor> $class
     *
     * @param  string  $class
     * @return bool
     */
    private static function isActorClass(string $class): bool
    {
        return Reflector::isStrictSubtype($class, RootModel::class) && Reflector::isStrictSubtype($class, Actor::class);
    }

    /**
     * Whether the value is a number that names a record of the class.
     *
     * @param  class-string<DomainModel>  $class
     * @param  string|int  $given
     * @return bool
     */
    private static function isNumberOf(string $class, string|int $given): bool
    {
        return ctype_digit((string) $given) && Reflector::isStrictSubtype($class, SequentialRecord::class);
    }

    /**
     * The record of the type with the number; refused when the type has no numbers or no such record.
     */
    private function recordNumbered(string $type, string $number): RootModel
    {
        $class = $this->classOf($type);

        if (! Reflector::isStrictSubtype($class, SequentialRecord::class)) {
            throw RecordNumberUnknown::withoutNumbers($type);
        }

        return self::numberedIn($class::offeredQuery(), $type, $number);
    }

    /**
     * The record of the query with the number; refused when it holds none.
     *
     * @template TModel of DomainModel
     *
     * @param  ModelQuery<TModel>  $query
     * @param  string  $type
     * @param  string|int  $given
     * @return TModel
     */
    private static function numberedIn(ModelQuery $query, string $type, string|int $given): DomainModel
    {
        $number = (int) $given;

        $query->scopes([self::NUMBER_SCOPE => $number]);

        return $query->option()->getOrThrow(RecordNumberUnknown::for($type, $number));
    }

    /**
     * The class when it is a root model; none for any other.
     *
     * @param  string  $class
     * @return Option<class-string<RootModel>>
     */
    private static function rootModelOf(string $class): Option
    {
        if (Reflector::isStrictSubtype($class, RootModel::class)) {
            return new Some($class);
        }

        return new None();
    }
}
