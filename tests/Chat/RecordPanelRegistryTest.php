<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Records\RecordReference;
use App\Http\Screens\Data\ChildScreenTabData;
use Domain\Chat\Support\RecordPanelRegistry;
use Domain\Documents\Models\Document;
use Domain\Memory\Models\Memory;
use Domain\Notes\Models\Note;
use Domain\Plans\Models\Plan;
use Domain\Questions\Models\Question;
use Domain\Tasks\Http\Pages\ChatTasksPage;
use Domain\Tasks\Models\Task;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordPanelRegistry::class)]
final class RecordPanelRegistryTest extends EngineTestCase
{
    /**
     * A page opens a record a text links to beside the chat by putting the end of its own address behind the chat's.
     *
     * @param  class-string  $model
     * @param  string  $route
     */
    #[TestWith([Plan::class, 'plans.show'])]
    #[TestWith([Task::class, 'tasks.show'])]
    #[TestWith([Memory::class, 'memories.show'])]
    #[TestWith([Document::class, 'documents.show'])]
    #[TestWith([Note::class, 'notes.show'])]
    #[TestWith([Question::class, 'questions.show'])]
    public function test_a_record_stands_beside_a_chat_at_the_end_of_its_own_address(string $model, string $route): void
    {
        $address = $this->domain(RecordPanelRegistry::class)->addressOf('chat', RecordReference::to($model, 'one'));

        $chat = route('chats.show', 'chat', absolute: false);

        $this->assertSame($chat.route($route, 'one', absolute: false), $address->get());
    }

    public function test_a_chat_names_both_addresses_of_the_records_of_each_tab_the_viewer_has(): void
    {
        $tabs = [ChildScreenTabData::ofPage(ChatTasksPage::class, ['inbox' => 'chat'])];

        [$tasks] = $this->domain(RecordPanelRegistry::class)->addressesIn('chat', $tabs);

        $this->assertSame(route('tasks.show', 'one', absolute: false), "{$tasks->ownStart}one");
        $this->assertSame(route('chats.tasks.show', ['chat', 'one'], absolute: false), "{$tasks->besideStart}one");
        $this->assertSame([], $this->domain(RecordPanelRegistry::class)->addressesIn('chat', []));
    }
}
