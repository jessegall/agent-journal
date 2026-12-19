<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Drivers\PromptDelivery;

/**
 * Counts the moments of a prompt's delivery a driver reports, in the order they came.
 */
final class CountedDelivery
{
    /**
     * Each moment reported: begin, taken or refused.
     *
     * @var list<string>
     */
    public array $moments = [];

    /**
     * The delivery whose moments are counted here.
     */
    public function delivery(): PromptDelivery
    {
        return new PromptDelivery($this->begin(...), $this->taken(...), $this->refused(...));
    }

    /**
     * Keeps that the prompt may be handed over now.
     */
    private function begin(): void
    {
        $this->moments[] = 'begin';
    }

    /**
     * Keeps that the program refused the prompt.
     */
    private function refused(): void
    {
        $this->moments[] = 'refused';
    }

    /**
     * Keeps that the prompt was handed over.
     */
    private function taken(): void
    {
        $this->moments[] = 'taken';
    }
}
