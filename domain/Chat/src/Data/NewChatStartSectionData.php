<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The component that supplies extra controls for starting a chat.
 */
#[TypeScript]
class NewChatStartSectionData extends JournalData
{
    public function __construct(public readonly PageComponentData $component) {}
}
