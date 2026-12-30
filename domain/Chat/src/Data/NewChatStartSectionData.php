<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The component that starts a chat in a folder on the user's machine.
 */
#[TypeScript]
class NewChatStartSectionData extends JournalData
{
    /**
     * @param  PageComponentData  $component
     * @param  bool  $isConnecting  whether the address goes on with a chat that waits for the user's terminal
     */
    public function __construct(
        public readonly PageComponentData $component,
        public readonly bool $isConnecting,
    ) {}
}
