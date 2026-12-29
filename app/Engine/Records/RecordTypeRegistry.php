<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\HangingRecord;
use App\Engine\Records\Contracts\NumberedReference;
use App\Engine\Records\Contracts\ViewerOnlyRecord;
use App\Engine\Records\Exceptions\RecordNamedByNumber;
use App\Engine\Records\Exceptions\RecordTypeUnknown;
use App\Engine\Reflection\Reflector;
use App\Engine\Search\Contracts\PrivateRecord;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use Override;

/**
 * The record types the listed domains offer, by the short name of each: Laravel's enforced morph map, filled by the
 * engine's service provider from the models each domain registers.
 */
#[Scoped]
final readonly class RecordTypeRegistry implements Contracts\RecordTypeRegistry
{
    public function __construct(private CurrentActor $current, private Container $container) {}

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
    public function findShownRecord(RecordReference $reference): Option
    {
        return $this->findClassOf($reference->type)->flatMap(
            fn (string $class): Option => $this->shownQueryOf($class)->whereKey($reference->id)->option(),
        );
    }

    /**
     * {@inheritDoc}
     *
     * @template TRecord of RootModel
     *
     * @param  class-string<TRecord>  $class
     * @param  Actor  $viewer
     * @return ModelQuery<TRecord>
     */
    #[Override]
    public function queryShownTo(string $class, Actor $viewer): ModelQuery
    {
        $query = $class::offeredQuery();

        if (self::isPrivate($class)) {
            /**
             * @var ModelQuery<PrivateRecord&TRecord> $private
             */
            $private = $query;

            $this->permissions()->limitToViewer($private, $class, $viewer);
        }

        return $query;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withoutHidden(string $class, array $references): array
    {
        if (! Reflector::isStrictSubtype($class, PrivateRecord::class)) {
            return $references;
        }

        $shownIds = $this->shownQueryOf($class)->whereKey(array_column($references, 'id'))->textsOf('id');

        return array_values(array_filter($references, self::isAmong(?, $shownIds)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hiddenFrom(Actor $viewer, array $references): array
    {
        $hidden = [];

        foreach (array_unique(array_column($references, 'type')) as $type) {
            foreach ($this->findClassOf($type) as $class) {
                if (! self::isPrivate($class)) {
                    continue;
                }

                $ofType = array_filter($references, static fn (RecordReference $one): bool => $one->type === $type);

                array_push($hidden, ...$this->hiddenOf($class, $viewer, array_values($ofType)));
            }
        }

        return $hidden;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function closedTo(Actor $viewer, array $references): array
    {
        $types = $this->viewerOnlyTypes();

        $isViewerOnly = static fn (RecordReference $one): bool => in_array($one->type, $types, true);

        return $this->hiddenFrom($viewer, array_values(array_filter($references, $isViewerOnly)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function viewerOnlyTypes(): array
    {
        $isViewerOnly = static fn (string $class): bool => Reflector::isStrictSubtype($class, ViewerOnlyRecord::class);

        return array_keys(array_filter(Relation::morphMap(), $isViewerOnly));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function closableTypes(): array
    {
        $isClosable = static fn (string $class): bool => Reflector::isStrictSubtype($class, ViewerOnlyRecord::class)
            || Reflector::isStrictSubtype($class, HangingRecord::class);

        return array_keys(array_filter(Relation::morphMap(), $isClosable));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function privateTypes(): array
    {
        return array_keys(array_filter(Relation::morphMap(), self::isPrivate(...)));
    }

    /**
     * The references to records of the private class that the viewer may not see.
     *
     * @param  class-string<PrivateRecord&RootModel>  $class
     * @param  Actor  $viewer
     * @param  list<RecordReference>  $references
     * @return list<RecordReference>
     */
    private function hiddenOf(string $class, Actor $viewer, array $references): array
    {
        $shown = $class::shownQuery()->whereKey(array_column($references, 'id'));

        $this->permissions()->limitToViewer($shown, $class, $viewer);

        $shownIds = $shown->textsOf('id');

        $isHidden = static fn (RecordReference $reference): bool => ! self::isAmong($reference, $shownIds);

        return array_values(array_filter($references, $isHidden));
    }

    /**
     * Whether the records of the class belong to some users alone.
     *
     * @phpstan-assert-if-true class-string<PrivateRecord&RootModel> $class
     *
     * @param  string  $class
     * @return bool
     */
    private static function isPrivate(string $class): bool
    {
        return Reflector::isStrictSubtype($class, PrivateRecord::class);
    }

    /**
     * Whether the reference names a record with one of the ids.
     *
     * @param  RecordReference  $reference
     * @param  list<string>  $ids
     * @return bool
     */
    private static function isAmong(RecordReference $reference, array $ids): bool
    {
        return in_array($reference->id, $ids, true);
    }

    /**
     * The records of the class the actor who acts now is shown: of private ones only those that actor may see.
     *
     * @param  class-string<RootModel>  $class
     * @return ModelQuery<covariant RootModel>
     */
    private function shownQueryOf(string $class): ModelQuery
    {
        $query = $class::shownQuery();

        if (self::isPrivate($class)) {
            /**
             * @var ModelQuery<PrivateRecord&RootModel> $private
             */
            $private = $query;

            $this->current->acting()->forAll($this->permissions()->limitToViewer($private, $class, ?));
        }

        return $query;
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
     * What a user may, made only where private records are read.
     */
    private function permissions(): UserPermissions
    {
        return $this->container->make(UserPermissions::class);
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

        self::assertNoNumber($reference->type, $reference->id);

        return $reference;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function idOf(string $class, string|int $given): string
    {
        if (is_a($class, NumberedReference::class, true)) {
            return $class::idNamedBy((string) $given);
        }

        $type = array_search($class, Relation::morphMap(), strict: true) ?: Str::snake(class_basename($class));
        $id = Str::chopStart((string) $given, "{$type}:");

        self::assertNoNumber($type, $id);

        return $id;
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

    /**
     * Refuses a number in place of an id.
     */
    private static function assertNoNumber(string $type, string $given): void
    {
        if (ctype_digit($given)) {
            throw RecordNamedByNumber::for($type, $given);
        }
    }
}
