<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One setting of the chat's agent its menu offers, such as its model: the setting's title and the values to choose.
 */
#[TypeScript]
final class ChatAgentSettingData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<ChatChoiceData>  $choices
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ChatChoiceData::class)]
        public readonly array $choices,
    ) {}

    /**
     * The setting of the agent with one choice for each value, the current value marked.
     *
     * @param  string  $title
     * @param  string  $agentId
     * @param  string  $setting
     * @param  list<string>  $values
     * @param  string  $current
     * @return self
     */
    public static function ofValues(
        string $title,
        string $agentId,
        string $setting,
        array $values,
        string $current,
    ): self {
        $choices = [];

        foreach ($values as $value) {
            $choices[] = ChatChoiceData::ofAgentSetting($agentId, $setting, $value, $current);
        }

        return new self($title, $choices);
    }
}
