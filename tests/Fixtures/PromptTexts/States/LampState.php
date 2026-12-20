<?php

declare(strict_types=1);

namespace Tests\Fixtures\PromptTexts\States;

/**
 * A state with a text for its agent, and a notice for a user.
 */
final class LampState
{
    /**
     * What the agent reads.
     */
    private function text(): string
    {
        return __('lamps.states.text').__('lamps.prompts.text');
    }

    /**
     * What the owner of the lamp reads.
     */
    private function noticeTitle(): string
    {
        return __('lamps.notices.title');
    }
}
