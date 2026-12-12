<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\DriverExit;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;

/**
 * Collects one turn of a program: how it ended and its final text.
 */
final class TurnCollector implements DriverListener
{
    public string $finalText = '';

    public bool $isCompleted = false;

    /**
     * What the agent wrote at each stop the journal refused, in order.
     *
     * @var list<string>
     */
    public array $refusedStopTexts = [];

    /**
     * Stores the text of the last output that ends the turn, and whether the turn completed.
     */
    public function output(DriverOutput $output): void
    {
        if ($output->type === DriverOutputType::Text) {
            return;
        }

        $this->finalText = $output->text;
        $this->isCompleted = $output->type === DriverOutputType::TurnCompleted;
    }

    /**
     * Answers a hook call with no decision.
     */
    public function hook(HookCall $call): HookResponse
    {
        return HookResponse::neutral();
    }

    /**
     * Does nothing when the driver ends.
     */
    public function ended(DriverExit $exit): void {}

    /**
     * The turn's reply: all the agent wrote when it wanted to stop, the last time included, each text once.
     */
    public function reply(): SessionReply
    {
        $written = $this->writtenTexts();
        $text = implode("\n\n", $written);

        return new SessionReply($text, $this->isCompleted);
    }

    /**
     * Each text the agent wrote at a stop, without blanks and repeats.
     *
     * @return list<string>
     */
    private function writtenTexts(): array
    {
        $texts = array_map(trim(...), [...$this->refusedStopTexts, $this->finalText]);
        $filled = array_filter($texts, static fn (string $text): bool => $text !== '');

        return array_values(array_unique($filled));
    }
}
