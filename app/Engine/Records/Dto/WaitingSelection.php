<?php

declare(strict_types=1);

namespace App\Engine\Records\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a source reads of its waiting records: for whom, how many and who asked them.
 */
final class WaitingSelection extends JournalDto
{
    /**
     * @param  WaitingViewer  $viewer
     * @param  int  $most  how many at most
     * @param  Option<list<string>>  $askerActorIds  none for the records of every asker
     */
    public function __construct(
        public readonly WaitingViewer $viewer,
        public readonly int $most,
        public readonly Option $askerActorIds = new None(),
    ) {}
}
