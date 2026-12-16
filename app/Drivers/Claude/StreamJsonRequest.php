<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

/**
 * The lines the journal writes to Claude in stream-json mode.
 */
final class StreamJsonRequest
{
    /**
     * The initialize.
     */
    private const string INITIALIZE = 'initialize';

    /**
     * The control request that makes the program initialize.
     *
     * @return array<string, mixed>
     */
    public static function initialize(): array
    {
        return [
            'type' => 'control_request',
            'request_id' => self::INITIALIZE,
            'request' => [
                'subtype' => self::INITIALIZE,
            ],
        ];
    }

    /**
     * The user message that carries a prompt.
     *
     * @param  string  $prompt
     * @return array<string, mixed>
     */
    public static function prompt(string $prompt): array
    {
        $message = [
            'role' => 'user',
            'content' => $prompt,
        ];

        return [
            'type' => 'user',
            'session_id' => '',
            'parent_tool_use_id' => null,
            'message' => $message,
        ];
    }
}
