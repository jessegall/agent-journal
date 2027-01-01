<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\RecordReference;

/**
 * A page written for review, with what it was made of and where its file stands.
 */
final class ReviewedPage extends JournalDto
{
    /**
     * @param  string  $id  the id of the copy, which names the folder of its file
     * @param  RecordReference  $record
     * @param  string  $fingerprint  of the texts the page was made of
     * @param  LinkAddress  $address  the address it was reviewed for
     * @param  string  $manifest  the digest of what the person is shown
     * @param  string  $digest  of the file
     * @param  int  $bytes
     * @param  string  $title  as the page shows it
     */
    public function __construct(
        public readonly string $id,
        public readonly RecordReference $record,
        public readonly string $fingerprint,
        public readonly LinkAddress $address,
        public readonly string $manifest,
        public readonly string $digest,
        public readonly int $bytes,
        public readonly string $title,
    ) {}
}
