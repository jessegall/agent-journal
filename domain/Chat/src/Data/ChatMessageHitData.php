<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One message a search of the chat found, with the name of who wrote it.
 */
#[TypeScript]
final class ChatMessageHitData extends JournalData
{
    public function __construct(
        public readonly string $id,
        public readonly string $writer,
    ) {}
}
