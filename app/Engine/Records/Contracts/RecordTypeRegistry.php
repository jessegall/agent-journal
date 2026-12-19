<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Domains\ChildModel;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Exceptions\RecordNumberUnknown;
use App\Engine\Records\RecordReference;

/**
 * The record types the listed domains offer, by the short name of each: Laravel's enforced morph map, filled by the
 * engine's service provider from each domain's recordTypes().
 */
interface RecordTypeRegistry
{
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
     * The records the references name, in the order of the references, each type read at once; one that is gone, or that no
     * domain offers, is left out.
     *
     * @param  list<RecordReference>  $references
     * @return list<RootModel>
     */
    public function findRecords(array $references): array;

    /**
     * The reference the user or an agent writes, type:id or type:number. A number is looked up; it is refused when the type
     * has no numbers or no record of that number.
     */
    public function referenceOf(string $text): RecordReference;

    /**
     * The id of the record of the class an agent names by its number or its id; a number is refused when
     * no record has it. A value of a class without numbers is the id already.
     *
     * @param  class-string<RootModel>  $class
     * @param  string|int  $given
     * @return string
     */
    public function idOf(string $class, string|int $given): string;

    /**
     * The id of the actor a text names: a record that is an actor by its number or reference, such as 17 or agent:17, or
     * by its own id; the text itself for anything else, as it may be the actor's id.
     *
     * @param  string|int  $given
     * @return string
     *
     * @throws RecordNumberUnknown
     */
    public function actorIdOf(string|int $given): string;

    /**
     * The id of the child an agent names by its number under its root or by its id; a number is refused when the root has
     * no child of that number. A value of a class without numbers is the id already.
     *
     * @param  class-string<ChildModel>  $class
     * @param  string  $rootId
     * @param  string|int  $given
     * @return string
     */
    public function childIdOf(string $class, string $rootId, string|int $given): string;
}
