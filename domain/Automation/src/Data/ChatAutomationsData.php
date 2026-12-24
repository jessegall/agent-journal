<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The automations of a chat, and what a new one is made with.
 */
#[TypeScript]
final class ChatAutomationsData extends JournalData
{
    /**
     * @param  list<ChatAutomationData>  $items
     * @param  bool  $canChange  whether the viewer may make, change and delete them
     * @param  string  $place  the chat, as a new one names it
     * @param  string  $createHref  starts a draft of a new one
     */
    public function __construct(
        #[DataCollectionOf(ChatAutomationData::class)]
        public readonly array $items,
        public readonly bool $canChange,
        public readonly string $place,
        public readonly string $createHref,
    ) {}
}
