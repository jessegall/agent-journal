<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Domains\ChildModel;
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

/**
 * The record types the listed domains offer, by the short name of each: Laravel's enforced morph map, filled by the
 * engine's service provider from each domain's recordTypes().
 */
final readonly class RecordTypeRegistry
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
     * The class of the records of a type, refusing a type no domain offers.
     *
     * @param  string  $type
     * @return class-string<RootModel>
     */
    public function classOf(string $type): string
    {
        return $this->findClassOf($type)->getOrThrow(RecordTypeUnknown::for($type));
    }

    /**
     * The class of the records of a type; none for a type no domain offers.
     *
     * @param  string  $type
     * @return Option<class-string<RootModel>>
     */
    public function findClassOf(string $type): Option
    {
        return Option::fromValue(Relation::getMorphedModel($type))->flatMap(self::rootModelOf(...));
    }

    /**
     * The record the reference names; none for a type no domain offers, and for a record that is gone or that its domain
     * does not offer.
     *
     * @param  RecordReference  $reference
     * @return Option<RootModel>
     */
    public function findRecord(RecordReference $reference): Option
    {
        return Option::fromValue(array_first($this->findRecords([$reference])));
    }

    /**
     * The records the references name, in the order of the references, each type read at once; one that is gone, or that no
     * domain offers, is left out.
     *
     * @param  list<RecordReference>  $references
     * @return list<RootModel>
     */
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
     * The class of the records that fill the contract; none when no domain offers one.
     *
     * @param  class-string  $contract
     * @return Option<class-string<RootModel>>
     */
    public function findClassFilling(string $contract): Option
    {
        foreach (Relation::morphMap() as $class) {
            if (! Reflector::isStrictSubtype($class, RootModel::class)) {
                continue;
            }

            if (Reflector::matchesType($class, $contract)) {
                return new Some($class);
            }
        }

        return None::create();
    }

    /**
     * The reference the user or an agent writes, type:id or type:number. A number is looked up; it is refused when the type
     * has no numbers or no record of that number.
     */
    public function referenceOf(string $text): RecordReference
    {
        $reference = RecordReference::fromText($text);

        if (! ctype_digit($reference->id)) {
            return $reference;
        }

        $record = $this->recordNumbered($reference->type, (int) $reference->id);

        return RecordReference::of($record);
    }

    /**
     * The id of the record of the class an agent names by its number or its id; a number is refused when
     * no record has it. A value of a class without numbers is the id already.
     *
     * @param  class-string<RootModel>  $class
     * @param  string|int  $given
     * @return string
     */
    public function idOf(string $class, string|int $given): string
    {
        if (! self::isNumberOf($class, $given)) {
            return (string) $given;
        }

        return (string) $this->recordNumbered(new $class()->getMorphClass(), (int) $given)->getKey();
    }

    /**
     * The id of the child an agent names by its number under its root or by its id; a number is refused when the root has
     * no child of that number. A value of a class without numbers is the id already.
     *
     * @param  class-string<ChildModel>  $class
     * @param  string  $rootId
     * @param  string|int  $given
     * @return string
     */
    public function childIdOf(string $class, string $rootId, string|int $given): string
    {
        if (! self::isNumberOf($class, $given)) {
            return (string) $given;
        }

        $rootClass = $this->classOf($class::rootType());
        $roots = $rootClass::offeredQuery()->whereKey($rootId);
        $children = $class::queryUnder($roots);
        $type = Str::snake(class_basename($class));

        return (string) self::numberedIn($children, $type, (int) $given)->getKey();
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
    private function recordNumbered(string $type, int $number): RootModel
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
     * @param  int  $number
     * @return TModel
     */
    private static function numberedIn(ModelQuery $query, string $type, int $number): DomainModel
    {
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
