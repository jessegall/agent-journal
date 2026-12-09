<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Http\Enums\PageData;
use App\Http\Navigation\Contracts\LiveValueChanged;
use Domain\Scripts\Contracts\ScriptTestRunEvent;

final readonly class ScriptTestProgressed implements LiveValueChanged, ScriptTestRunEvent
{
    public function __construct(public string $runId) {}

    public function eventName(): string
    {
        return PageData::ScriptTests->eventName();
    }

    /**
     * @return array<string, never>
     */
    public function deliveredProps(): array
    {
        return [];
    }
}
