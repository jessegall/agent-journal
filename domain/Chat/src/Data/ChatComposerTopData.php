<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Rows above the message box: the component that draws them and what it draws.
 */
#[TypeScript]
final class ChatComposerTopData extends JournalData
{
    /**
     * @param  PageComponentData  $component
     * @param  JournalData  $content
     * @param  list<string>  $seen  what the rows show that a sender has to have seen; sent along with a message
     */
    public function __construct(
        public readonly PageComponentData $component,
        public readonly JournalData $content,
        public readonly array $seen = [],
    ) {}
}
