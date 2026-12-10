<?php

declare(strict_types=1);

namespace Tests\Fixtures\WrappedTextKeys;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Dtos\AgentText;

/**
 * A prompt rendered from a wrapped bare key, beside one from the key itself and one from a text with values.
 */
final readonly class AttentionPrompt
{
    public function __construct(private AgentTextRenderer $texts) {}

    public function wrapped(): string
    {
        return $this->texts->render(AgentText::of('core.messages.attention'));
    }

    public function plain(): string
    {
        return $this->texts->render('core.messages.attention');
    }

    public function withValues(int $count): string
    {
        return $this->texts->render(AgentText::of('core.reminders.more', ['count' => $count]));
    }
}
