<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One choice of the agent menu, such as a model: its word, the address that makes it, and whether it is the agent's now.
 */
#[TypeScript]
final class ChatChoiceData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $url,
        public readonly bool $isCurrent,
    ) {}

    /**
     * The choice that sets one of the agent's settings, such as its model, to the value; current when it is the
     * agent's now.
     */
    public static function ofAgentSetting(string $agentId, string $setting, string $value, string $current): self
    {
        $url = ReaderActionAddress::of(UpdateAgentCommand::class, $agentId, [$setting => $value]);

        return new self($value, $url, $value === $current);
    }
}
