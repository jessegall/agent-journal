<?php

declare(strict_types=1);

namespace App\Engine\Records\Dto;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Carbon\CarbonInterface;

/**
 * A record that waits until a user answers it: what it is, since when it waits and the page that opens it.
 */
final class WaitingRecord extends JournalDto
{
    /**
     * @param  RecordReference  $record
     * @param  string  $title
     * @param  Icon|ExtensionIcon  $icon  that of its sort, so a question and a plan differ at a glance
     * @param  string  $address
     * @param  CarbonInterface  $since
     * @param  Option<RecordReference>  $place  the record it stands in, such as a chat; none for one that stands by itself
     * @param  Option<string>  $askerActorId  who waits for the answer
     */
    public function __construct(
        public readonly RecordReference $record,
        public readonly string $title,
        public readonly Icon|ExtensionIcon $icon,
        public readonly string $address,
        public readonly CarbonInterface $since,
        public readonly Option $place = new None(),
        public readonly Option $askerActorId = new None(),
    ) {}
}
