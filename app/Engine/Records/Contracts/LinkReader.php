<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Domains\DomainModel;
use App\Engine\Records;
use App\Engine\Records\RecordReference;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The links between records: what a page or a tool reads.
 */
#[Scoped]
#[Bind(Records\LinkReader::class)]
interface LinkReader
{
    /**
     * What the record is about: the records its links go to, in the order of the links.
     *
     * @param  RecordReference  $record
     * @return list<RecordReference>
     */
    public function subjectsOf(RecordReference $record): array;

    /**
     * What each of the records of the class is about, by its id; a record that is about nothing is left out.
     *
     * @param  class-string<DomainModel>  $class
     * @param  list<string>  $ids
     * @return array<string, list<RecordReference>>
     */
    public function subjectsOfAll(string $class, array $ids): array;

    /**
     * The ids of the records of the class that are about the subject, in the order of their links; a record that only
     * mentions it is left out.
     *
     * @param  RecordReference  $subject
     * @param  class-string<DomainModel>  $class
     * @return list<string>
     */
    public function idsWithSubject(RecordReference $subject, string $class): array;

    /**
     * The ids of the records of the class that are linked to the record, either way round, in the order of their links.
     *
     * @param  RecordReference  $record
     * @param  class-string<DomainModel>  $class
     * @return list<string>
     */
    public function idsLinkedTo(RecordReference $record, string $class): array;

    /**
     * The ids of the records of the class that were linked to the record last, either way round, the newest link first.
     *
     * @param  RecordReference  $record
     * @param  class-string<DomainModel>  $class
     * @param  int  $limit
     * @return list<string>
     */
    public function newestIdsLinkedTo(RecordReference $record, string $class, int $limit): array;

    /**
     * Keeps the records of the query that are linked to the record, either way round.
     *
     * @param  Builder<covariant Model>  $query
     * @param  RecordReference  $record
     */
    public function keepLinkedTo(Builder $query, RecordReference $record): void;

    /**
     * The ids of the records of the class that are linked to any of the records of the type, either way round, each once
     * and in the order of their links.
     *
     * @param  class-string<DomainModel>  $type
     * @param  list<string>  $ids
     * @param  class-string<DomainModel>  $class
     * @return list<string>
     */
    public function idsLinkedToAny(string $type, array $ids, string $class): array;

    /**
     * Whether a link joins the two records, either way round.
     */
    public function isLinked(RecordReference $one, RecordReference $different): bool;

    /**
     * The records each of these is linked to among the others, read at once: the texts of both ends, by either of them.
     *
     * @param  list<RecordReference>  $records
     * @param  list<RecordReference>  $others
     * @return array<string, list<string>>
     */
    public function linkedAmong(array $records, array $others): array;
}
