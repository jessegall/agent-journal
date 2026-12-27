<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The two addresses of one sort of record, such as the tasks: its own page, and the panel beside a chat. Each is the
 * start of an address, which ends with the id of a record.
 */
#[TypeScript]
final class RecordAddressData extends JournalData
{
    public function __construct(
        public readonly string $ownStart,
        public readonly string $besideStart,
    ) {}
}
