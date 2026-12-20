<?php

declare(strict_types=1);

namespace Tests\Fixtures\PromptTexts;

use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;

/**
 * Lamps that tell agents and people something.
 */
final class Lamps
{
    /**
     * A line for an agent with a text of its own and one from the prompts.
     *
     * @return list<ContextLine>
     */
    public function lines(): array
    {
        return [new ContextLine(__('lamps.line')), new ContextLine(__('lamps.prompts.line'))];
    }

    /**
     * A refusal with a text that stands under no prompts.
     */
    public function refusal(): StateResponse
    {
        return StateResponse::deny(__('lamps.refusal'));
    }

    /**
     * What an agent is asked.
     */
    public function namePrompt(): string
    {
        return __('lamps.name').__('lamps.prompts.name');
    }

    /**
     * A title for people, once from the prompts.
     */
    public function title(): string
    {
        return __('lamps.title').__('lamps.prompts.title');
    }
}
