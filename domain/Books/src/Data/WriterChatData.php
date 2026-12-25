<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chat of the viewer of a book with its writer, under the name of the writer.
 */
#[TypeScript]
final class WriterChatData extends JournalData
{
    /**
     * @param  string  $inboxId
     * @param  string  $name
     * @param  Option<DriverMarkData>  $mark
     */
    public function __construct(
        public readonly string $inboxId,
        public readonly string $name,
        public readonly Option $mark,
    ) {}
}
