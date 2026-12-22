<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Commands\RecordServedRequest;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use App\Engine\RequestLog\Models\RequestLogEntry;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Lottery;

#[Handles(RecordServedRequestCommand::class)]
final readonly class RecordServedRequestHandler extends CommandHandler
{
    /**
     * One entry in this many trims the log back to its limit, so it holds a few more for a moment.
     */
    private const int TRIM_ODDS = 20;

    public function __construct(
        #[Config('journal.request_log.entries_limit')]
        private int $entriesLimit,
    ) {}

    /**
     * Creates the entry and keeps only the newest ones.
     */
    public function handle(RecordServedRequestCommand $command, RecordServedRequestData $data): RequestLogEntry
    {
        $entry = RequestLogEntry::create($data, $command->actor);

        if (Lottery::odds(1, self::TRIM_ODDS)->choose()) {
            RequestLogEntry::deleteBeyondNewest($this->entriesLimit);
        }

        return $entry;
    }
}
