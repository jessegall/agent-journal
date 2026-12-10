<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Agents\Models\AgentSession;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Sessions\Commands\LinkSessionOrigin\LinkSessionOriginCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A record is linked to the session it came from once; linking it again changes nothing.
 */
#[TestsCommand(LinkSessionOriginCommand::class)]
final class LinkSessionOriginTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_record_is_linked_to_its_session_once(): void
    {
        $session = $this->journal->owner()->idleAgent('Main')->startSession('Main', 'Main')->sessionCalled('Main');
        $agent = RecordIdentity::of($this->journal->agentCalled('Main'));
        $origin = new RecordIdentity(AgentSession::linkType(), $session->id);

        $this->journal->asSystem(new LinkSessionOriginCommand($agent, $origin));
        $this->journal->asSystem(new LinkSessionOriginCommand($agent, $origin));

        $this->assertSame(1, Link::query()->where('target_id', $session->id)->count());
    }
}
