<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

/**
 * The answer of a tool of a server in the shape a driver gives it to the journal.
 */
final readonly class RecordedToolAnswer
{
    private const string CODEX_RECORDING = 'tests/Recordings/Hooks/codex-native-delegation.json';

    /**
     * Where the recording keeps the finish of a tool of a server.
     */
    private const string CODEX_FINISH = 'runs.siblings and nested children.9.hook';

    /**
     * The text as Claude gives it: a list of blocks.
     *
     * @param  string  $text
     * @return list<array{type: string, text: string}>
     */
    public static function ofClaude(string $text): array
    {
        return [[
            'type' => 'text',
            'text' => $text,
        ]];
    }

    /**
     * The text as Codex gives it: the recorded answer of a server, with this text in place of the one it held.
     *
     * @param  string  $text
     * @return array<string, mixed>
     */
    public static function ofCodex(string $text): array
    {
        $recording = File::json(base_path(self::CODEX_RECORDING));
        $answer = Arr::array($recording, self::CODEX_FINISH.'.tool_response');

        Arr::set($answer, 'content.0.text', $text);

        return $answer;
    }
}
