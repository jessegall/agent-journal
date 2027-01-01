<?php

declare(strict_types=1);

namespace Tests\Engine\DomainSwitches;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Contracts\RunningWorkSource;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Events\DomainSwitchUpdated;
use App\Engine\DomainSwitches\Exceptions\DomainSwitchRefused;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Sharing\Models\SharedLinkLease;
use Domain\Autofill\AutofillDomain;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Memory\MemoryDomain;
use Domain\Notes\Tests\Support\SeedsNotes;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Toolkits\Images\RunningToolkitWork;
use Domain\Toolkits\ToolkitsDomain;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsRowsOfTables;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject(UpdateDomainSwitchCommand::class)]
final class UpdateDomainSwitchTest extends EngineTestCase
{
    use CountsRowsOfTables;
    use SeedsInbox;
    use SeedsNotes;
    use SeedsSharedLinks;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->actor();
    }

    public function test_fifty_times_off_and_on_leaves_what_names_its_records_and_nothing_more(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;
        $taskId = $this->recordsAroundANote($chatId);
        $pages = [route('chats.show', ['inbox' => $chatId]), route('tasks.show', ['task' => $taskId])];
        $before = $this->rowsOfTables();

        $this->switch('notes', false);

        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }

        $this->switch('notes', true);

        $once = $this->rowsOfTables();

        foreach (range(2, 50) as $time) {
            $this->switch('notes', false);
            $this->switch('notes', true);
        }

        $this->assertSame([], $this->switchedOff());
        $this->assertSame($once, $this->rowsOfTables());

        foreach (['notes', 'tags', 'tagged_records', 'comments', 'chat_dock_items', 'tasks'] as $table) {
            $this->assertSame($before[$table], $once[$table], $table);
        }
    }

    public function test_switching_a_domain_off_records_it_and_reloads_the_workers(): void
    {
        $this->recordEvents();

        $this->switch('memory', false);

        $this->assertSame([MemoryDomain::class], $this->switchedOff());
        $this->assertRaised(DomainSwitchUpdated::class);

        Bus::assertDispatched(ReloadServer::class);
    }

    public function test_switching_documents_off_ends_their_public_links_and_on_again_opens_none(): void
    {
        $this->leaseShared();
        $seeded = $this->seededLink((string) Str::ulid());

        $this->switch('documents', false);
        $this->switch('documents', true);

        $this->assertLinkEnded($seeded['link'], 'switched_off');
        $this->assertSame(0, SharedLinkLease::query()->running()->count());
    }

    public function test_switching_a_domain_on_again_takes_it_off_the_switched_off_ones(): void
    {
        $this->switch('memory', false);
        $this->switch('memory', true);

        $this->assertSame([], $this->switchedOff());
    }

    public function test_a_core_domain_is_never_switched_off(): void
    {
        $label = new AgentsDomain()->title();

        $this->expectExceptionObject(DomainSwitchRefused::coreDomain($label));

        $this->switch('agents', false);
    }

    public function test_a_key_no_domain_has_is_refused(): void
    {
        $this->expectExceptionObject(DomainSwitchRefused::unknown('nothing-here'));

        $this->switch('nothing-here', false);
    }

    public function test_switching_a_domain_on_switches_on_every_domain_it_requires(): void
    {
        $this->switch('notifications', false);
        $this->switch('profiles', false);
        $this->switch('terminals', false);

        $this->switch('terminals', true);

        $this->assertSame([], $this->switchedOff());
    }

    public function test_switching_a_domain_off_leaves_the_domains_that_require_it_switched_on(): void
    {
        $this->switch('chat', false);

        $this->assertNotContains(AutofillDomain::class, $this->switchedOff());
    }

    /**
     * Switches the domain the key names on or off.
     */
    public function test_a_domain_that_runs_work_is_not_switched_off_until_it_is_done(): void
    {
        $this->app->instance(RunningToolkitWork::class, new class implements RunningWorkSource
        {
            #[Override]
            public function runningWork(): array
            {
                return ['Building the toolkit of Writer'];
            }
        });

        $this->assertThrows(fn () => $this->switch('toolkits', false), DomainSwitchRefused::class);
        $this->assertSame([], $this->switchedOff());

        $this->app->forgetInstance(RunningToolkitWork::class);

        $this->switch('toolkits', false);

        $this->assertSame([ToolkitsDomain::class], $this->switchedOff());
    }

    /**
     * @param  string  $domain
     * @param  bool  $isOn
     * @return void
     */
    private function switch(string $domain, bool $isOn): void
    {
        $data = UpdateDomainSwitchData::new($isOn);

        $this->dispatch(new UpdateDomainSwitchCommand($domain, $data));
    }

    /**
     * A note with a tag and a comment, a task that names it and its card in a chat.
     */
    private function recordsAroundANote(string $chatId): string
    {
        $note = $this->note($this->project()->id, 'Boxes', 'Count them.');
        $record = "note:{$note->id}";

        $this->dispatch(new TagRecordsCommand(TagRecordsData::new([$record], ['boxes'], true)));
        $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Twice.', $record)));
        $this->dispatch(new CreateDockItemCommand($chatId, CreateDockItemData::new($record)));

        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new("Read {$record}")))->id;
    }

    /**
     * The class of every domain switched off.
     *
     * @return list<string>
     */
    private function switchedOff(): array
    {
        return $this->app->make(SwitchedOffDomainReader::class)->classes();
    }
}
