<?php

declare(strict_types=1);

namespace Domain\Documents\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Support\RecordNumberWriter;

/**
 * A document as other domains get it: its number and title, and its text when the find asked for it.
 */
interface DocumentContract extends ApiRecord
{
    /**
     * The number that names it.
     */
    public int $number { get; }

    /**
     * What it is called.
     */
    public string $title { get; }

    /**
     * The address of its own page.
     */
    public function address(): string;

    /**
     * The reference that names it, which its events are placed at.
     */
    public function reference(): RecordReference;

    /**
     * The document as it reads: its title, its text with the records it names by number, and its outline.
     *
     * @param  RecordNumberWriter  $numbers
     * @return RecordReaderData
     *
     * @throws RelationNotSelected when the text was not selected
     */
    public function reading(RecordNumberWriter $numbers): RecordReaderData;
}
