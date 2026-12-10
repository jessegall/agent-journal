<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Navigation\Contracts\LiveValueChanged;
use Domain\Scripts\Contracts\ScriptTestRunEvent;

/**
 * A test run of a script went on or was cancelled: only the script editor open on that script reads its tests again.
 *
 * @deprecated
 */
final readonly class ScriptTestProgressed implements LiveValueChanged, ScriptTestRunEvent
{
    public function __construct(public string $runId, public string $sourceKey) {}

    public function eventName(): string
    {
        return PageData::ScriptTests->eventNameFor($this->sourceKey);
    }

    /**
     * @return array<string, never>
     */
    public function deliveredProps(): array
    {
        return [];
    }
}
