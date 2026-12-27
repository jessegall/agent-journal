<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use Domain\Automation\Models\AutomationRun;
use Domain\Core\Inboxes\Models\Inbox;
use RuntimeException;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * Reads what stands in a chat, and how the automations in it ended.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait ReadsAutomationChats
{
    /**
     * The words of the messages in the chat, the oldest first.
     *
     * @param  string  $chatId
     * @return list<string>
     */
    private function bodiesIn(string $chatId): array
    {
        return Inbox::query()->findOrFail($chatId)->messages()->reorder('number')->pluck('body')->all();
    }

    /**
     * How many runs ended in each way.
     *
     * @return array<string, int>
     */
    private function endings(): array
    {
        return AutomationRun::query()
            ->get()
            ->countBy(static fn (AutomationRun $run): string => $run->status->value)
            ->sortKeys()
            ->all();
    }
}
