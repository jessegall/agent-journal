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
     * The answer the turn gave.
     */
    public function reply(): SessionReply
    {
        return new SessionReply($this->finalText, $this->isCompleted);
    }
}
