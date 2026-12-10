<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Contracts\DriverEvents;
use App\Engine\Drivers\DriverExit;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookAnswer;
use App\Engine\Drivers\HookCall;

/**
 * Hears one turn of a program and keeps how it ended and its final text.
 */
final class TurnCollector implements DriverEvents
{
    public string $finalText = '';

    public bool $isCompleted = false;

    public function output(DriverOutput $output): void
    {
        if ($output->type === DriverOutputType::Text) {
            return;
        }

        $this->finalText = $output->text;
        $this->isCompleted = $output->type === DriverOutputType::TurnCompleted;
    }

    public function hook(HookCall $call): HookAnswer
    {
        return new HookAnswer(HookDecision::Neutral, '');
    }

    public function ended(DriverExit $exit): void {}

    public function answer(): SessionAnswer
    {
        return new SessionAnswer($this->finalText, $this->isCompleted);
    }
}
