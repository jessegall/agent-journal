<?php

declare(strict_types=1);

namespace App\Support\Pipelines\Pipes;

use App\Bus\Contracts\Pipe;
use App\Processes\Data\CommandReport;
use App\Support\Pipelines\Data\ApiAnswer;

/**
 * Reports a call's answer as JSON: pretty by default, on one line when asked.
 */
final readonly class NotifyAnswer implements Pipe
{
    public function handle(ApiAnswer $answer): CommandReport
    {
        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | ($answer->isOneLine ? 0 : JSON_PRETTY_PRINT);

        return CommandReport::ending(0)->line((string) json_encode($answer->answer->toArray(), $flags));
    }
}
