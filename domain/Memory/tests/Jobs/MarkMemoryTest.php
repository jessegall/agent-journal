<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Exceptions\MemoryRefused;
use Domain\Memory\Jobs\MarkMemory;
use Domain\Memory\Resources\MemoryResource;
use Inertia\Testing\AssertableInertia;
use Override;

#[Tests(MarkMemory::class)]
final class MarkMemoryTest extends EngineTestCase
{
    use SeedsToolCalls;

    private const string SAMPLE_TEXT = 'Run only the domain tests.';

    private const string SAMPLE_EDIT = 'Run the domain tests first.';

    private Actor $user;

    private Actor $agent;

    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->actor();
        $this->agent = $this->newActor();

        $members = [
            $this->user,
            $this->agent,
        ];

        $this->chatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), $members)->id;
    }

    public function test_a_memory_saved_in_a_chat_run_is_marked_once_with_its_number_and_opens_for_its_agent_only(): void
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $memory = $this->saveMemory(self::SAMPLE_TEXT);
        $mark = $this->marksOf(MarkMemory::SAVED)[0];

        $this->assertCount(1, $this->marksOf(MarkMemory::SAVED));
        $this->assertSame(__('memory.mark.number', ['number' => $memory->number]), $mark->preview);
        $this->assertSame(self::SAMPLE_TEXT, $this->factsOf($mark, $this->agent)[1]);
        $this->assertNotContains(self::SAMPLE_TEXT, $this->factsOf($mark, $this->user));
    }

    public function test_the_text_of_a_memory_never_stands_in_the_mark_s_line_or_its_details(): void
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $this->saveMemory(self::SAMPLE_TEXT);

        $mark = $this->marksOf(MarkMemory::SAVED)[0];

        $this->assertStringNotContainsString(self::SAMPLE_TEXT, $mark->subject);
        $this->assertStringNotContainsString(self::SAMPLE_TEXT, $mark->preview);
        $this->assertStringNotContainsString(self::SAMPLE_TEXT, (string) json_encode($mark->toArray()));
    }

    public function test_an_edit_is_marked_as_a_line_of_its_kind_and_the_first_text_still_opens(): void
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $memory = $this->saveMemory(self::SAMPLE_TEXT);
        $data = UpdateMemoryData::from(['text' => self::SAMPLE_EDIT]);

        $this->asActor($this->agent, fn () => $this->dispatch(new UpdateMemoryCommand($memory->id, $data)));

        $this->assertSame(self::SAMPLE_EDIT, $this->factsOf($this->marksOf(MarkMemory::EDITED)[0], $this->agent)[1]);
        $this->assertSame(self::SAMPLE_TEXT, $this->factsOf($this->marksOf(MarkMemory::SAVED)[0], $this->agent)[1]);
    }

    public function test_weighing_three_memories_one_of_them_unchanged_is_marked_once_with_a_count_of_three(): void
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $memories = [
            $this->saveMemory('First'),
            $this->saveMemory('Second'),
            $this->saveMemory('Third'),
        ];

        $ids = array_map(static fn (MemoryResource $memory): string => $memory->id, $memories);

        $weights = [
            $memories[0]->number => 2,
            $memories[1]->number => 9,
            $memories[2]->number => 5,
        ];

        $this->asActor($this->agent, fn () => $this->dispatch(new WeighMemoriesCommand($ids, WeighMemoriesData::from(['weights' => $weights]))));

        $marks = $this->marksOf(MarkMemory::WEIGHED);

        $this->assertCount(1, $marks);
        $this->assertSame(trans_choice('memory.mark.count', 3, ['count' => 3]), $marks[0]->preview);
        $this->assertCount(0, $this->marksOf(MarkMemory::EDITED));
    }

    public function test_a_refused_batch_marks_nothing(): void
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $agentMemory = $this->saveMemory('Mine');
        $foreignData = CreateMemoryData::from(['text' => 'Theirs', 'weight' => 5]);
        $foreign = $this->asActor($this->user, fn (): MemoryResource => $this->dispatch(new CreateMemoryCommand($foreignData)));

        $weights = [
            $agentMemory->number => 2,
            $foreign->number => 2,
        ];

        $command = new WeighMemoriesCommand([
            $agentMemory->id,
            $foreign->id,
        ], WeighMemoriesData::from(['weights' => $weights]));

        $this->assertThrows(fn () => $this->asActor($this->agent, fn () => $this->dispatch($command)), MemoryRefused::class);
        $this->assertCount(0, $this->marksOf(MarkMemory::WEIGHED));
    }

    public function test_a_memory_saved_outside_a_run_is_saved_without_a_mark(): void
    {
        $memory = $this->saveMemory(self::SAMPLE_TEXT);

        $this->assertDatabaseHas('memories', ['id' => $memory->id]);
        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page->has('entries.items', 0));
    }

    /**
     * Saves a memory as the agent; gives the memory.
     */
    private function saveMemory(string $text): MemoryResource
    {
        $data = CreateMemoryData::from(['text' => $text, 'weight' => 5]);

        return $this->asActor($this->agent, fn (): MemoryResource => $this->dispatch(new CreateMemoryCommand($data)));
    }

    /**
     * The marks of the memory action in the chat, the first first.
     *
     * @param  string  $key
     * @return list<ChatMark>
     */
    private function marksOf(string $key): array
    {
        return array_values(array_filter(
            ChatMark::query()->inInbox($this->chatId)->firstUpTo(20)->get()->all(),
            static fn (ChatMark $mark): bool => $mark->mark_key->getOrElse('') === $key,
        ));
    }

    /**
     * The values of the facts the mark opens with for the viewer.
     *
     * @param  ChatMark  $mark
     * @param  Actor  $viewer
     * @return list<string>
     */
    private function factsOf(ChatMark $mark, Actor $viewer): array
    {
        $dialog = $this->app->make(MarkRegistry::class)->read($mark, $viewer);

        return array_column($dialog->toArray()['facts'], 'value');
    }
}
