<?php

declare(strict_types=1);

namespace App\Http\Dialogs\Contracts;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\ShareSectionData;

/**
 * A part a domain puts above the choices in the dialog that shares one of its records.
 */
interface ShareSectionSource
{
    /**
     * The part for the record; none for a record the domain has nothing to say about.
     *
     * @param  RecordReference  $record
     * @return Option<ShareSectionData>
     */
    public function sectionFor(RecordReference $record): Option;

    /**
     * The address of the page of one version of the record; none when it has no such version or is not of the domain.
     *
     * @param  RecordReference  $record
     * @param  int  $version
     * @return Option<string>
     */
    public function pageOf(RecordReference $record, int $version): Option;
}
