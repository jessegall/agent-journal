<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Drivers\DriverStartOptions;

/**
 * The messages the journal writes to the Codex app server.
 */
final class AppServerRequest
{
    public const string INITIALIZE_ID = 'initialize';

    public const string THREAD_ID = 'thread';

    private const string TURN_ID = 'turn';

    private const string CLIENT_NAME = 'agent-journal';

    private const string CLIENT_VERSION = '6';

    private const array POLICY = [
        'approvalPolicy' => 'never',
        'sandbox' => 'danger-full-access',
    ];

    /**
     * The request that introduces the journal.
     *
     * @return array<string, mixed>
     */
    public static function initialize(): array
    {
        $client = ['clientInfo' => [
            'name' => self::CLIENT_NAME,
            'version' => self::CLIENT_VERSION,
        ]];

        return self::request(self::INITIALIZE_ID, 'initialize', $client);
    }

    /**
     * The notice that the journal has been introduced.
     *
     * @return array<string, mixed>
     */
    public static function initialized(): array
    {
        return ['method' => 'initialized'];
    }

    /**
     * The request that opens a new thread for the start.
     *
     * @return array<string, mixed>
     */
    public static function startThread(DriverStartOptions $start): array
    {
        $params = [
            'model' => $start->model,
            'cwd' => $start->workingDirectory,
            ...self::POLICY,
        ];

        return self::request(self::THREAD_ID, 'thread/start', $params);
    }

    /**
     * The request that resumes a thread.
     *
     * @return array<string, mixed>
     */
    public static function resumeThread(string $threadId): array
    {
        $params = [
            'threadId' => $threadId,
            ...self::POLICY,
        ];

        return self::request(self::THREAD_ID, 'thread/resume', $params);
    }

    /**
     * The request that starts a turn with a prompt.
     *
     * @return array<string, mixed>
     */
    public static function startTurn(string $threadId, string $prompt): array
    {
        $input = [[
            'type' => 'text',
            'text' => $prompt,
        ]];

        return self::request(self::TURN_ID, 'turn/start', ['threadId' => $threadId, 'input' => $input]);
    }

    /**
     * A request with its id, method and parameters.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private static function request(string $id, string $method, array $params): array
    {
        return ['id' => $id, 'method' => $method, 'params' => $params];
    }
}
