<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Jobs\MarkMemory;
use Domain\Memory\Resources\MemoryResource;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Override;

#[Tests(MarkMemory::class)]
final class MarkMemoryTest extends EngineTestCase
{
    use SeedsToolCalls;

    /**
     * The sample text.
     */
    private const string SAMPLE_TEXT = 'Run only the domain tests.';

    /**
     * The sample edit.
     */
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

        $members = [$this->user, $this->agent];

        $this->chatId = $this->domain(Inboxes::class)->create(label: 'Talk', members: $members)->id;
    }

    public function test_a_memory_saved_in_a_chat_run_is_marked_once_with_its_number_and_opens_for_everyone_in_the_chat(): void
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $memory = $this->saveMemory(self::SAMPLE_TEXT);
        $mark = $this->marksOf(MarkMemory::SAVED)[0];

        $this->assertCount(1, $this->marksOf(MarkMemory::SAVED));
        $this->assertSame(__('memory.mark.number', ['number' => $memory->number]), $mark->preview->get());
        $this->assertSame(self::SAMPLE_TEXT, $this->factsOf($mark)[1]);
    }

    public function test_the_text_of_a_memory_never_stands_in_the_mark_s_line_or_its_details(): void
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $this->saveMemory(self::SAMPLE_TEXT);

        $mark = $this->marksOf(MarkMemory::SAVED)[0];

        $this->assertStringNotContainsString(self::SAMPLE_TEXT, $mark->subject);
        $this->assertStringNotContainsString(self::SAMPLE_TEXT, $mark->preview->get());
        $this->assertStringNotContainsString(self::SAMPLE_TEXT, (string) json_encode($mark->toArray()));
    }

    public function test_an_edit_is_marked_as_a_line_of_its_type_and_the_first_text_still_opens(): void
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $memory = $this->saveMemory(self::SAMPLE_TEXT);
        $data = UpdateMemoryData::from(['text' => self::SAMPLE_EDIT]);

        $this->asActor($this->agent, fn () => $this->dispatch(new UpdateMemoryCommand($memory->id, $data)));

        $this->assertSame(self::SAMPLE_EDIT, $this->factsOf($this->marksOf(MarkMemory::EDITED)[0])[1]);
        $this->assertSame(self::SAMPLE_TEXT, $this->factsOf($this->marksOf(MarkMemory::SAVED)[0])[1]);
    }

    public function test_weighing_three_memories_one_of_them_unchanged_is_marked_once_with_a_count_of_three(): void
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $memories = [$this->saveMemory('First'), $this->saveMemory('Second'), $this->saveMemory('Third')];

        $ids = array_map(static fn (MemoryResource $memory): string => $memory->id, $memories);

        $weights = [
            $memories[0]->number => 2,
            $memories[1]->number => 9,
            $memories[2]->number => 5,
        ];

        $this->asActor(
            $this->agent,
            fn () => $this->dispatch(new WeighMemoriesCommand($ids, WeighMemoriesData::from(['weights' => $weights]))),
        );

        $marks = $this->marksOf(MarkMemory::WEIGHED);

        $this->assertCount(1, $marks);
        $this->assertSame(trans_choice('memory.mark.count', 3, ['count' => 3]), $marks[0]->preview->get());
        $this->assertCount(0, $this->marksOf(MarkMemory::EDITED));
    }

    public function test_a_refused_batch_marks_nothing(): void
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $agentMemory = $this->saveMemory('Mine');
        $data = WeighMemoriesData::from(['weights' => [$agentMemory->number => 10]]);
        $command = new WeighMemoriesCommand([$agentMemory->id], $data);

        $this->assertThrows(
            fn () => $this->asActor($this->agent, fn () => $this->dispatch($command)),
            ValidationException::class,
        );

        $this->assertCount(0, $this->marksOf(MarkMemory::WEIGHED));
    }

    public function test_a_memory_saved_outside_a_run_is_saved_without_a_mark(): void
    {
        $memory = $this->saveMemory(self::SAMPLE_TEXT);

        $this->assertDatabaseHas('memories', ['id' => $memory->id]);

        $this->get("/chats/{$this->chatId}")->assertInertia(
            fn (AssertableInertia $page) => $page->has('entries.items', 0),
        );
    }

    /**
     * Saves a memory as the agent; gives the memory.
     */
    private function saveMemory(string $text): MemoryResource
    {
        $data = CreateMemoryData::from([
            'text' => $text,
            'weight' => 5,
        ]);

        return $this->asActor($this->agent, fn (): MemoryResource => $this->dispatch(new CreateMemoryCommand($data)));
    }

    /**
     * The marks of the memory action in the chat, the first first.
     *
     * @param  string  $key
     * @return list<ChatMarkResource>
     */
    private function marksOf(string $key): array
    {
        return array_values(array_filter(
            ChatMark::query()->inInbox($this->chatId)->firstUpTo(20)->get()->all(),
            static fn (ChatMarkResource $mark): bool => $mark->markKey->getOrElse('') === $key,
        ));
    }

    /**
     * The values of the facts the mark opens with.
     *
     * @param  ChatMarkResource  $mark
     * @return list<string>
     */
    private function factsOf(ChatMarkResource $mark): array
    {
        $dialog = $this->app->make(MarkRegistry::class)->read($mark);

        return array_column($dialog->toArray()['facts'], 'value');
    }
}
