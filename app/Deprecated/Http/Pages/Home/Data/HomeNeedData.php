<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Home\Data;

use App\Agents\Models\AgentSession;
use App\Deprecated\Http\Data\RecordPanelData;
use App\Deprecated\Processes\Enums\Tone;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One item that needs the owner: what it is, a line on where it comes from, and the one action that answers it, which
 * opens its record in a side panel when it names one and its address otherwise.
 *
 * @deprecated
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
     * The need a failed session raises: its agent stopped on an error.
     */
    public static function needOf(AgentSession $session): self
    {
        $resource = $session->asResource();
        $name = $session->agent->name;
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
