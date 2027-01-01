<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use App\Engine\Sharing\Enums\LinkDoor;

/**
 * The public address a link can be opened at now.
 */
final class LinkAddress extends JournalDto
{
    /**
     * @param  string  $origin  such as https://journal.example, without a path
     * @param  LinkDoor  $door
     * @param  Option<CarbonInterface>  $seenAt  when the tunnel that gives it was last seen alive; none for a direct one
     */
    public function __construct(
        public readonly string $origin,
        public readonly LinkDoor $door,
        public readonly Option $seenAt = new None(),
    ) {}
}
