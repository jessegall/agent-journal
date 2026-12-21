<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Commands\RecordServedRequest;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use App\Engine\RequestLog\Models\RequestLogEntry;
use Illuminate\Container\Attributes\Config;

#[Handles(RecordServedRequestCommand::class)]
final readonly class RecordServedRequestHandler extends CommandHandler
{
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

        RequestLogEntry::deleteBeyondNewest($this->entriesLimit);

        return $entry;
    }
}
