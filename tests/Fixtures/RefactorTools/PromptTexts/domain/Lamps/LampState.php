<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PromptTexts\domain\Lamps;

/**
 * What an agent is told of a lamp.
 */
final class LampState
{
    /**
     * That it is lit.
     */
    public function text(): string
    {
        return __('lamps.states.root.lit');
    }
}
