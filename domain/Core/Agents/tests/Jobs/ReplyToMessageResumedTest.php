<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\AgentContainer;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Enums\ImageResumeBlock;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Live\RecordsChanged;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\LetsAgentReply;
use Illuminate\Support\Facades\Event;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Engine\Fixtures\FirstImageSource;
use Tests\Engine\Fixtures\ImageSourcesDomain;
use Tests\Support\Attributes\Tests;

/**
 * The replies of an agent that answered in its chat before.
 */
#[Tests(ReplyToMessage::class)]
final class ReplyToMessageResumedTest extends AgentContainerTestCase
{
    use LetsAgentReply;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        FirstImageSource::$offer = null;
        FirstImageSource::$keepsPins = false;

        Event::fake([RecordsChanged::class]);

        $this->startChat();
        $this->letAgentReply(self::QUESTION, $this->driverShowing(self::RECORDING, self::QUESTION, ?));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ImageSourcesDomain::class];
    }

    #[DataProvider('resumeOutcomes')]
    public function test_a_chat_resumes_after_an_image_change(bool $canResume): void
    {
        $session = AgentSession::query()->sole();
        $sessionId = $session->provider_session_id;
        $previous = $session->driver_image->get();
        $candidate = 'sha256:updated-agent-image';
        $this->docker->heldImages['updated-agent-image'] = $candidate;
        $this->docker->output = "2.1.0 (Claude Code)\n";

        FirstImageSource::$offer = DriverImageData::from([
            ...$previous->toArray(),
            'imageDigest' => $candidate,
        ]);

        $name = new AgentContainer($this->agent->actorId())->name();
        $this->docker->endContainer($name);

        $this->letAgentReply(
            self::RESUMED_QUESTION,
            $this->driverResuming(...),
            function () use ($canResume, $candidate, $name): void {
                $image = $this->docker->inspectNamed($name)->get()->imageDigest;

                if (! $canResume && $image->select($candidate)->isDefined()) {
                    throw new RuntimeException('The driver could not resume.');
                }
            },
        );

        $kept = $session->refresh();
        $receipt = $kept->driver_image->get();
        $expectedImage = $canResume ? $candidate : $previous->imageDigest;

        $this->assertSame($sessionId, $kept->provider_session_id);
        $this->assertSame($expectedImage, $receipt->imageDigest);
        $this->assertSame($expectedImage, $this->docker->inspectNamed($name)->get()->imageDigest->get());
        $this->assertSame(['apple', 'apple'], $this->replies());
        $this->assertCount($canResume ? 4 : 5, $this->docker->startedContainers);
        $this->assertCount($canResume ? 3 : 4, $this->docker->removedContainers);
        $this->assertSame($canResume ? ImageResumeBlock::None : ImageResumeBlock::ResumeFailed, $receipt->resumeBlock);

        $first = $this->docker->startedContainers[0];
        $new = $this->docker->startedContainers[3];
        $this->assertEquals($first->mounts, $new->mounts);
    }

    /**
     * Whether the new image accepts the saved session before the prompt is sent.
     *
     * @return array<string, array{bool}>
     */
    public static function resumeOutcomes(): array
    {
        return ['resumed' => [true], 'refused' => [false]];
    }

    public function test_the_first_reply_stands_in_the_chat_and_its_user_is_told(): void
    {
        $this->assertSame(['apple'], $this->replies());
        $this->assertCount(1, $this->docker->startedContainers);

        Event::assertDispatched(
            RecordsChanged::class,
            fn (
                RecordsChanged $change,
            ): bool => in_array($this->user->actorId(), $change->userIds, true) && $change->group === 'MessageEvent',
        );
    }

    public function test_a_turn_that_is_stopped_writes_no_reply_and_keeps_the_container(): void
    {
        $this->letAgentReply(
            'Which fruit word did you reply with first?',
            $this->driverResuming(...),
            fn () => $this->dispatch(new StopDriverRunCommand(DriverRun::query()->notEnded()->sole()->id)),
        );

        $this->assertSame(['apple'], $this->replies());
        $this->assertCount(1, $this->docker->startedContainers);

        $commands = array_merge(...array_map(
            static fn (array $exec): array => $exec['start']->command,
            $this->docker->execs,
        ));

        $this->assertContains('/usr/local/bin/journal-process-stop', $commands);
    }

    public function test_the_conversation_goes_on_in_a_new_container_after_a_restart_of_the_machine(): void
    {
        $this->docker->endContainer(new AgentContainer($this->agent->actorId())->name());

        $this->letAgentReply('Reply with that one word only.', $this->driverResuming(...));

        $this->assertCount(2, $this->docker->startedContainers);
        $this->assertSame(['container-1'], $this->docker->removedContainers);
        $this->assertSame(['apple', 'apple'], $this->replies());
        $this->assertFalse(DriverRun::query()->notEnded()->exists());
    }
}
