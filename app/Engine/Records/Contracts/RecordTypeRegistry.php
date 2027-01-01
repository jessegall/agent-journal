<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainModel;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records;
use App\Engine\Records\Exceptions\RecordNamedByNumber;
use App\Engine\Records\RecordReference;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The record types the listed domains offer, by the short name of each: Laravel's enforced morph map, filled by the
 * engine's service provider from the models each domain registers.
 */
#[Scoped]
#[Bind(Records\RecordTypeRegistry::class)]
interface RecordTypeRegistry
{
    /**
     * The types whose records can be shared by a public link: those that are Shareable and have a policy.
     *
     * @return list<string>
     */
    public function shareableTypes(): array;

    /**
     * The class of the records of a type, refusing a type no domain offers.
     *
     * @param  string  $type
     * @return class-string<RootModel>
     */
    public function classOf(string $type): string;

    /**
     * The class of the records of a type; none for a type no domain offers.
     *
     * @param  string  $type
     * @return Option<class-string<RootModel>>
     */
    public function findClassOf(string $type): Option;

    /**
     * The record the reference names; none for a type no domain offers, and for a record that is gone or that its domain
     * does not offer.
     *
     * @param  RecordReference  $reference
     * @return Option<RootModel>
     */
    public function findRecord(RecordReference $reference): Option;

    /**
     * The record the reference names as the actor who acts now is shown it, the drafts of that actor too; none when it is
     * gone or that actor may not see it.
     *
     * @param  RecordReference  $reference
     * @return Option<RootModel>
     */
    public function findShownRecord(RecordReference $reference): Option;

    /**
     * The records of the class the viewer may be shown as others see them: published ones, and of private ones only the
     * viewer's own.
     *
     * @template TRecord of RootModel
     *
     * @param  class-string<TRecord>  $class
     * @param  Actor  $viewer
     * @return ModelQuery<TRecord>
     */
    public function queryShownTo(string $class, Actor $viewer): ModelQuery;

    /**
     * The references without the private records the actor who acts now may not see, in the same order.
     *
     * @param  class-string<RootModel>  $class
     * @param  list<RecordReference>  $references
     * @return list<RecordReference>
     */
    public function withoutHidden(string $class, array $references): array;

    /**
     * The references to private records the viewer may not see, or that are gone.
     *
     * @param  Actor  $viewer
     * @param  list<RecordReference>  $references
     * @return list<RecordReference>
     */
    public function hiddenFrom(Actor $viewer, array $references): array;

    /**
     * The records the references name, in the order of the references, each type read at once; one that is gone, or that no
     * domain offers, is left out.
     *
     * @param  list<RecordReference>  $references
     * @return list<RootModel>
     */
    public function findRecords(array $references): array;

    /**
     * The reference an agent writes, type:id; refused when it names the record by its number.
     */
    public function referenceOf(string $text): RecordReference;

    /**
     * The id of the record the agent names. A number is accepted for records that support numbered references.
     *
     * @param  class-string<DomainModel>  $class
     * @param  string|int  $given
     * @return string
     */
    public function idOf(string $class, string|int $given): string;

    /**
     * The id of the actor a text names: a record that is an actor by its id, or the actor by its own; a number is refused.
     *
     * @param  string|int  $given
     * @return string
     *
     * @throws RecordNamedByNumber
     */
    public function actorIdOf(string|int $given): string;

    /**
     * Those of the references to records only their viewers may see that the viewer may not see.
     *
     * @param  Actor  $viewer
     * @param  list<RecordReference>  $references
     * @return list<RecordReference>
     */
    public function closedTo(Actor $viewer, array $references): array;

    /**
     * The ids of the viewers who may see the record, asked for many of them at once.
     *
     * @param  RecordReference  $record
     * @param  list<Actor>  $viewers
     * @return list<string>
     */
    public function viewersOf(RecordReference $record, array $viewers): array;

    /**
     * The types of the records only their viewers may see.
     *
     * @return list<string>
     */
    public function viewerOnlyTypes(): array;

    /**
     * The types of the records that can be closed to a user: those only their viewers may see and those hanging on one.
     *
     * @return list<string>
     */
    public function closableTypes(): array;

    /**
     * The types of the records that belong to some users alone, those only their viewers may see among them.
     *
     * @return list<string>
     */
    public function privateTypes(): array;
}
