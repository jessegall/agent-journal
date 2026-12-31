<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Migrations;

use Domain\Core\Agents\Contracts\PrivateTurns;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Core/Agents/database/migrations/2028_01_02_140000_keep_who_wrote_in_a_chat_and_left.php')]
final class KeepWhoLeftMigrationTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    private const string MIGRATION = '2028_01_02_140000_keep_who_wrote_in_a_chat_and_left.php';

    #[WritesRecords('A chat of an older version, which did not keep who left.')]
    public function test_a_chat_somebody_wrote_in_and_left_before_the_update_is_not_private(): void
    {
        $user = $this->actor();
        $other = $this->newActor();
        $agent = $this->agentActor();
        $inboxId = $this->openInbox('Shared', $user, $other, $agent)->id;
        $this->asActor($other, fn () => $this->domain(InboxesApi::class)->send($inboxId, 'List the machines.'));
        DB::table('inbox_members')->where('inbox_id', $inboxId)->where('actor_id', $other->actorId())->delete();

        $migration = require base_path('domain/Core/Agents/database/migrations/'.self::MIGRATION);
        $migration->up();

        $runId = $this->workInRun($agent, $inboxId)->id;

        $this->assertFalse($this->app->make(PrivateTurns::class)
            ->isPrivateTo($user->actorId(), $agent->actorId(), $runId));
    }
}
