<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use Illuminate\Support\Facades\File;
use Tests\Support\Dto\RecordedLine;
use Tests\Support\RecordedDriver;

/**
 * The recorded turn of Codex as it goes when the turn fails: with all it reported before, and with why at its end.
 */
final readonly class FailedTurnRecording
{
    /**
     * The driver whose turns end with this reason.
     */
    public static function endingWith(string $reason): RecordedDriver
    {
        $lines = [];

        foreach (File::lines(base_path('tests/Recordings/Drivers/codex-app-server.jsonl'))->filter() as $text) {
            $entry = json_decode($text, true);
            $message = json_decode($entry['line'], true);

            if (data_get($message, 'method') === 'turn/completed') {
                data_set($message, 'params.turn.status', 'failed');
                data_set($message, 'params.turn.error', ['message' => $reason]);

                $entry['line'] = json_encode($message);
            }

            $lines[] = RecordedLine::ofJson(json_encode($entry));
        }

        return new RecordedDriver($lines);
    }
}
