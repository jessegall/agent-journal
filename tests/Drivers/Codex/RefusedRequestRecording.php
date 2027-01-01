<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use Illuminate\Support\Facades\File;
use Tests\Support\Dto\RecordedLine;
use Tests\Support\RecordedDriver;

/**
 * The recorded start of Codex as it goes when it refuses one of the journal's requests.
 */
final readonly class RefusedRequestRecording
{
    /**
     * The driver that answers the request with this id with an error that says this.
     */
    public static function refusing(string $requestId, string $reason): RecordedDriver
    {
        $lines = [];

        foreach (File::lines(base_path('tests/Recordings/Drivers/codex-app-server-published-instructions.jsonl'))->filter() as $text) {
            $entry = json_decode($text, true);
            $message = json_decode($entry['line'], true);
            $isAnswer = $entry['direction'] === 'out' && data_get($message, 'id') === $requestId;

            if ($isAnswer) {
                $error = ['code' => -32600, 'message' => $reason];

                $entry['line'] = json_encode(['id' => $requestId, 'error' => $error]);
            }

            $lines[] = RecordedLine::ofJson(json_encode($entry));
        }

        return new RecordedDriver($lines);
    }
}
