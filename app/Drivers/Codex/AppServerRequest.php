<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Drivers\DriverStartOptions;

/**
 * The messages the journal writes to the Codex app server.
 */
final class AppServerRequest
{
    /**
     * The initialize id.
     */
    public const string INITIALIZE_ID = 'initialize';

    /**
     * The thread id.
     */
    public const string THREAD_ID = 'thread';

    /**
     * The turn id.
     */
    private const string TURN_ID = 'turn';

    /**
     * The client name.
     */
    private const string CLIENT_NAME = 'agent-journal';

    /**
     * The client version.
     */
    private const string CLIENT_VERSION = '6';

    /**
     * The policy.
     */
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
        return self::request(self::INITIALIZE_ID, 'initialize', ['clientInfo' => [
            'name' => self::CLIENT_NAME,
            'version' => self::CLIENT_VERSION,
        ]]);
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
     * @param  DriverStartOptions  $start
     * @return array<string, mixed>
     */
    public static function startThread(DriverStartOptions $start): array
    {
        return self::request(self::THREAD_ID, 'thread/start', [
            'model' => $start->model->key(),
            'cwd' => $start->workingFolder,
            ...self::POLICY,
        ]);
    }

    /**
     * The request that resumes a thread.
     *
     * @param  string  $threadId
     * @return array<string, mixed>
     */
    public static function resumeThread(string $threadId): array
    {
        return self::request(self::THREAD_ID, 'thread/resume', [
            'threadId' => $threadId,
            ...self::POLICY,
        ]);
    }

    /**
     * The request that starts a turn with a prompt.
     *
     * @param  string  $threadId
     * @param  string  $prompt
     * @return array<string, mixed>
     */
    public static function startTurn(string $threadId, string $prompt): array
    {
        $input = [[
            'type' => 'text',
            'text' => $prompt,
        ]];

        return self::request(self::TURN_ID, 'turn/start', [
            'threadId' => $threadId,
            'input' => $input,
        ]);
    }

    /**
     * A request with its id, method and parameters.
     *
     * @param  string  $id
     * @param  string  $method
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private static function request(string $id, string $method, array $parameters): array
    {
        return [
            'id' => $id,
            'method' => $method,
            'params' => $parameters,
        ];
    }
}
