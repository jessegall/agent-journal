<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\CloseDeletedQuestion;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Questions\QuestionsApi;

#[ListenerTest(CloseDeletedQuestion::class)]
final class CloseDeletedQuestionTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_a_deleted_question_leaves_the_dock(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();

        $this->domain(QuestionsApi::class)->delete($question->id);

        $this->assertSame(0, DockItem::query()->openIn($chat->id)->count());
    }
}
