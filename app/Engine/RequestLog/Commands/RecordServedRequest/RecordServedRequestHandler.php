<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Commands\RecordServedRequest;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use App\Engine\RequestLog\Models\RequestLogEntry;

/**
 * Writes a served request in the request log.
 */
#[Handles(RecordServedRequestCommand::class)]
final readonly class RecordServedRequestHandler extends CommandHandler
{
    /**
     * Creates the entry.
     */
    public function handle(RecordServedRequestCommand $command, RecordServedRequestData $data): RequestLogEntry
    {
        return RequestLogEntry::create($data, $command->actor);
    }
}
