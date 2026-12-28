<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Turns;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Enums\ImageResumeBlock;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Core/Agents/database/migrations/2027_02_06_110100_hand_over_again_what_an_agent_never_answered.php')]
final class UnansweredMessagesMigrationTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The migration of the test, by its path in the domain.
     */
    private const string MIGRATION = '2027_02_06_110100_hand_over_again_what_an_agent_never_answered.php';

    #[TestWith(['resume_failed', true])]
    #[TestWith(['none', false])]
    #[WritesRecords('A session whose image an older version blamed for its lost conversation.')]
    public function test_an_agent_that_read_messages_in_silent_turns_goes_on_with_all_of_them(
        string $block,
        bool $isStuck,
    ): void {
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->openInbox('Bike shop', [$user, $agent])->id;

        $this->asActor($user, static fn () => $inboxes->send($inboxId, 'Before'));
        $this->asActor($agent, static fn () => $inboxes->send($inboxId, 'Done'));

        $this->travel(1)->minutes();

        $askedIds = array_map(
            fn (string $text): string => $this->asActor($user, static fn (): string => $inboxes->send($inboxId, $text)->id),
            ['Please install it', 'hey'],
        );

        $runId = $this->silentTurnOf($agent, $inboxId, $block);

        foreach ($inboxes->findMessages(MessageFilters::inInbox($inboxId)->first(20)) as $message) {
            DB::table('message_readers')->insertOrIgnore([
                'id' => strtolower((string) str()->ulid()),
                'message_id' => $message->id,
                'actor_id' => $agent->actorId(),
                'created_at' => now(),
            ]);
        }

        $migration = require base_path('domain/Core/Agents/database/migrations/'.self::MIGRATION);

        $migration->up();

        $readIds = DB::table('message_readers')->where('actor_id', $agent->actorId())->pluck('message_id');
        $handedOver = $inboxes->findMessages(MessageFilters::inInbox($inboxId)->first(20))->keys()->diff($readIds);

        $this->assertSame($isStuck ? $askedIds : [], $handedOver->sort()->values()->all());
        $this->assertSame($isStuck, DriverRun::query()->findOrFail($runId)->is_to_go_on);
    }

    /**
     * The id of a turn for the inbox that ended without a word, on an image that was blamed for it.
     */
    private function silentTurnOf(Actor $agent, string $inboxId, string $block): string
    {
        $image = DriverImageData::from([
            'commands' => [],
            'imageDigest' => 'sha256:one',
            'machine' => 'one',
            'platform' => 'linux/arm64',
            'providerDigest' => 'two',
            'resumeBlock' => ImageResumeBlock::from($block),
        ]);

        $this->recordSession($agent, AppServerDriver::class, 'codex-1', new Some($image));

        $run = new CreateDriverRunCommand(
            $agent->actorId(),
            $inboxId,
            DriverRun::hashOf('silent'),
            driver: AppServerDriver::class,
            workingFolder: None::create(),
        );

        $runId = $this->dispatch($run)->id;

        $this->dispatch(new EndDriverRunCommand($runId));

        return $runId;
    }
}
