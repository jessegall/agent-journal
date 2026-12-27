<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;

/**
 * Opens a secret as a command an agent runs.
 */
trait OpensSecrets
{
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    private const string PROCESS_ID = '01jcccccccccccccccccccccccc';

    /**
     * An agent with a process the token was made for.
     */
    private function runningAgent(): Actor
    {
        $agent = $this->agentActor();

        $this->app
            ->make(ShellSegmentCache::class)
            ->registerProcess($agent->actorId(), self::PROCESS_ID, 'deploy', self::TOKEN);

        return $agent;
    }

    /**
     * Uses the process token to open a secret without signing a user in.
     */
    private function open(string $secretId, string $processId = self::PROCESS_ID): TestResponse
    {
        Auth::logout();

        return $this->post("/line-tokens/secret/{$secretId}", headers: [
            'Authorization' => 'Bearer '.self::TOKEN,
            'Journal-Segment' => $processId,
        ]);
    }
}
