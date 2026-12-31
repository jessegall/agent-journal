<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Recipients;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Notifications\Tests\Support\ResolvesNotifications;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Commands\CompileScript\CompileScriptCommand;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Jobs\CompileScriptsAgain;
use Domain\Scripts\Language\ScriptRegistry;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Recipients\NotificationSender;
use Domain\Scripts\Runs\CompiledScriptCache;
use Domain\Scripts\Runs\ScriptChain;
use Domain\Scripts\Tests\Fixtures\EchoKeyword;
use Domain\Scripts\Tests\Fixtures\EchoWordsDomain;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

#[TestSubject(NotificationSender::class)]
final class NotificationSenderTest extends EngineTestCase
{
    use ResolvesMessages;
    use ResolvesNotifications;
    use SeedsAccounts;
    use SeedsInbox;

    private const string URGENT_SCRIPT = 'Urgent';

    private const string URGENT_BODY = 'This is urgent';

    public function test_an_urgent_message_gives_the_writer_of_a_me_script_one_notice_and_nobody_else(): void
    {
        $this->recordNotifications();

        $writer = $this->actor();
        $colleague = $this->newActor();
        $outsider = $this->newActor();
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Me\n\nON MessageCreated AS event\n  IF event.body CONTAINS \"urgent\"\n    SEND \"Urgent: {event.body}\"\n  END\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: self::URGENT_SCRIPT, source: $source)),
        );

        $shared = $this->openInbox('Team', [$writer, $colleague]);

        $elsewhere = $this->openInbox('Other', [$colleague, $outsider]);

        $this->asActor(
            $colleague,
            fn () => $this->domain(InboxesApi::class)->send($shared->id, self::URGENT_BODY),
        );

        $this->asActor(
            $colleague,
            fn () => $this->domain(InboxesApi::class)->send($elsewhere->id, self::URGENT_BODY),
        );

        $notifications = $this->notificationsCreated();

        $this->assertCount(1, $notifications);
        $this->assertSame($writer->actorId(), $notifications[0]->recipient);
        $this->assertSame(self::URGENT_SCRIPT, $notifications[0]->title);
    }

    #[TimeLimit(seconds: 10, reason: 'Two agents and their scripts write ten messages before the chain stops.')]
    public function test_two_scripts_in_a_loop_stop_after_ten_and_the_writer_is_notified_once(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $this->recordNotifications();

        $writer = $this->actor();
        $first = $this->agentActor();
        $second = $this->agentActor();
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  REQUIRE event.authorId IS NOT actor.id\n  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: event.inboxId, body: \"ping\")\nEND\n";

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Ping', source: $source)));

        $inbox = $this->openInbox('Echo', [$writer, $first, $second]);

        $this->domain(InboxesApi::class)->send($inbox->id, 'start');

        // The second agent's same ping stands once, so one chain of the two runs.
        $this->assertCount(1 + ScriptChain::LIMIT, $this->messagesIn($inbox->id));
        $this->assertCount(1, $this->notificationTextsFor($writer->actorId()));
    }

    public function test_a_script_whose_word_is_gone_keeps_what_it_misses_and_its_writer_is_notified_once(): void
    {
        $this->recordNotifications();

        $writer = $this->actor();
        $scriptId = $this->createEchoScript();

        $this->switchEchoWordsOff();

        $this->dispatch(new CompileScriptCommand($scriptId, new Some('User')));
        $this->dispatch(new CompileScriptCommand($scriptId, new Some('User')));

        $this->assertSame([Keyword::of(EchoKeyword::class)->words], Script::query()->findOrFail($scriptId)->missing);
        $this->assertCount(1, $this->notificationsCreated());
        $this->assertCount(1, $this->notificationTextsFor($writer->actorId()));
    }

    public function test_the_job_leaves_a_script_whose_words_did_not_change(): void
    {
        $this->recordNotifications();

        $this->actor();

        $scriptId = $this->createEchoScript();

        $this->switchEchoWordsOff();

        $this->app->call([new CompileScriptsAgain(), 'handle']);
        $this->app->call([new CompileScriptsAgain(), 'handle']);

        $this->assertSame([Keyword::of(EchoKeyword::class)->words], Script::query()->findOrFail($scriptId)->missing);
        $this->assertCount(1, $this->notificationsCreated());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [EchoWordsDomain::class];
    }

    /**
     * Saves a script whose agents read an ECHO when they stop, and gives its id.
     */
    private function createEchoScript(): string
    {
        return $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Echo',
                    source: "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  ECHO \"stopped\"\nEND\n",
                ),
            ),
        )
            ->id;
    }

    /**
     * Switches the test domain that gives ECHO off, as a journal whose domain was switched off starts again.
     */
    private function switchEchoWordsOff(): void
    {
        $config = $this->domain(Repository::class);
        $domains = array_diff($config->get('journal.domains'), [EchoWordsDomain::class]);

        $config->set('journal.domains', array_values($domains));

        $this->restartDomains();

        $this->app->forgetInstance(CompiledScriptCache::class);
        $this->app->forgetInstance(ScriptRegistry::class);
    }
}
