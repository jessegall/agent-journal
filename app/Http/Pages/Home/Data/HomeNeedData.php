<?php

declare(strict_types=1);

namespace App\Http\Pages\Home\Data;

use App\Agents\Models\AgentSession;
use App\Http\Data\RecordPanelData;
use App\Processes\Enums\Tone;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One item that needs the owner: what it is, a line on where it comes from, and the one action that answers it, which
 * opens its record in a side panel when it names one and its address otherwise.
 */
#[TypeScript]
final class HomeNeedData extends Data
{
    public function __construct(
        public readonly string $label,
        public readonly string $line,
        public readonly string $actionLabel,
        public readonly string $href,
        public readonly Tone $tone,
        public readonly RecordPanelData|Optional $panel = new Optional(),
    ) {}

    /**
     * @param  array<string, string>  $names  each agent's name by its id
     */
    public static function needOf(AgentSession $session, array $names): self
    {
        $resource = $session->asResource();
        $name = $names[$resource->agentId];
        $address = route('agents.agent', ['agent' => $resource->agentId], false);

        return new self(
            "{$name} stopped on an error",
            "{$resource->turnFailure}",
            'Open',
            $address,
            Tone::Danger,
        );
    }
}
