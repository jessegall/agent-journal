<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\RequestLog\Resources\RequestLogEntryResource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A request the journal served as a line of the request log: the request, the address of its details and whether they
 * are open beside the log.
 */
#[TypeScript]
final class RequestLogItemData extends JournalData
{
    public function __construct(
        public readonly RequestLogEntryResource $entry,
        public readonly string $actorName,
        public readonly string $href,
        public readonly bool $isOpen,
    ) {}
}
