<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Sessions\Events\HookCalled;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Engine\Support\RecordsRepeatedEvents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Verifies that redelivering a hook event reaches its listeners again.
 */
#[TestSubject(HookCalled::class)]
final class HookCalledTest extends EngineTestCase
{
    use RecordsRepeatedEvents;

    /**
     * @param  string  $provider
     * @param  list<string>  $calls  the recorded hook calls of one turn
     */
    #[TestWith(['claude', ['prompt', 'shell command', 'tool finished', 'stop', 'session end']])]
    #[TestWith(['claude', ['subagent launch', 'subagent start', 'subagent launched', 'subagent tool call', 'subagent stop']])]
    #[TestWith(['claude', ['skill load', 'skill loaded', 'web search finished', 'stop']])]
    #[TestWith(['codex', ['prompt', 'shell command', 'tool finished', 'stop', 'session end']])]
    #[TestWith(['codex', ['subagent launch', 'subagent start', 'subagent launched', 'subagent stop']])]
    public function test_a_hook_call_that_is_sent_again_reaches_every_listener(string $provider, array $calls): void
    {
        $runId = $this->startRun($provider);

        foreach ($calls as $call) {
            $this->play($runId, $provider, $call);

            $this->assertReachesAllAgain(HookCalled::class);
        }
    }
}
