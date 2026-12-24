<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Someone in a chat whose words an automation can wait for, as the form offers them.
 */
#[TypeScript]
final class ChatAutomationSpeakerData extends JournalData
{
    /**
     * @param  string  $value  the id of the actor
     * @param  string  $label
     */
    public function __construct(public readonly string $value, public readonly string $label) {}

    /**
     * The members of a chat, each as a choice.
     *
     * @param  list<string>  $memberIds
     * @param  array<string, string>  $names  the name of each actor by its id
     * @return list<self>
     */
    public static function listOf(array $memberIds, array $names): array
    {
        $unknown = __('automation.page.unknown_speaker');

        return array_map(static fn (string $id): self => new self($id, $names[$id] ?? $unknown), $memberIds);
    }
}
