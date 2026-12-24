<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Records\RecordReference;
use Domain\Chat\Support\RecordPanelRegistry;
use Domain\Documents\Models\Document;
use Domain\Memory\Models\Memory;
use Domain\Notes\Models\Note;
use Domain\Plans\Models\Plan;
use Domain\Questions\Models\Question;
use Domain\Tasks\Models\Task;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RecordPanelRegistry::class)]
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

        $this->assertSame(route('chats.show', 'chat').route($route, 'one', absolute: false), $address->get());
    }
}
