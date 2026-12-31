<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the dialog over a chat says while its user has to choose how the agent goes on.
 */
#[TypeScript]
final class ChatNoticeChoiceData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $place  where the command of the notice is run
     */
    public function __construct(
        public readonly string $title,
        public readonly string $place,
    ) {}
}
