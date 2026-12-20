<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;

/**
 * The links between records: what a page or a tool reads.
 */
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
     * The ids of the records of the class that are about the subject, in the order of their links; a record that only
     * mentions it is left out.
     *
     * @param  RecordReference  $subject
     * @param  class-string<RootModel>  $class
     * @return list<string>
     */
    public function idsWithSubject(RecordReference $subject, string $class): array;

    /**
     * The ids of the records of the class that are linked to the record, either way round, in the order of their links.
     *
     * @param  RecordReference  $record
     * @param  class-string<RootModel>  $class
     * @return list<string>
     */
    public function idsLinkedTo(RecordReference $record, string $class): array;

    /**
     * Whether a link joins the two records, either way round.
     */
    public function isLinked(RecordReference $one, RecordReference $different): bool;
}
