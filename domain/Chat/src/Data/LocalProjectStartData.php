<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\CreationOptionData;
use App\Http\Data\PageActionData;
use Domain\Chat\Data\Builders\LocalProjectStartDataBuilder;

/**
 * An item in the list of projects to start in, for a folder on the user's machine: Start makes the project that waits
 * on its folder, and the page then shows the command that links the folder and starts the work, until it has started.
 */
#[Buildable]
final class LocalProjectStartData extends JournalData
{
    use LocalProjectStartDataBuilder;

    /**
     * @param  CreationOptionData  $option  the item in the list of projects
     * @param  string  $startLabel  the button that makes the project and shows its command
     * @param  string  $createHref  where Start posts, to make the project that waits on its folder
     * @param  Option<string>  $command  the command that links the folder and starts the work; none before Start or
     *                                   once its code ended
     * @param  Option<string>  $expiresAt  when the command stops working, as an ISO 8601 time; none without a command
     * @param  Option<PageActionData>  $renewal  gives a new command; only there once the command ran out unused
     * @param  string  $endedTitle  what the page says once the command ran out
     * @param  string  $endedText
     * @param  string  $connectingTitle  what the page says while it waits on the command
     * @param  string  $commandLine  what to do with the command
     * @param  string  $waitingLabel  the line while the page waits on the command
     * @param  string  $expiresLabel  the words before the time the command stops working
     * @param  string  $copyLabel
     * @param  string  $copiedLabel
     * @param  string  $cancelLabel
     * @param  string  $cancelHref  where Cancel sends, to withdraw the project and its command
     * @param  Option<string>  $project  the project the command connects, as a record reference; none before Start
     * @param  Option<int>  $startedAt  when Start made the command, as a Unix time; none before Start
     */
    public function __construct(
        public readonly CreationOptionData $option,
        public readonly string $startLabel,
        public readonly string $createHref,
        public readonly Option $command,
        public readonly Option $expiresAt,
        public readonly Option $renewal,
        public readonly string $endedTitle,
        public readonly string $endedText,
        public readonly string $connectingTitle,
        public readonly string $commandLine,
        public readonly string $waitingLabel,
        public readonly string $expiresLabel,
        public readonly string $copyLabel,
        public readonly string $copiedLabel,
        public readonly string $cancelLabel,
        public readonly string $cancelHref,
        public readonly Option $project,
        public readonly Option $startedAt,
    ) {}
}
