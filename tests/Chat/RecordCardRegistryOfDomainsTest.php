<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Records\RecordReference;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\QuestionCardData;
use Domain\Questions\Models\Question;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(RecordCardRegistry::class)]
final class RecordCardRegistryOfDomainsTest extends EngineTestCase
{
    use SeedsBookmarks;
    use SeedsInbox;

    public function test_the_cards_of_all_records_of_a_type_are_read_at_once(): void
    {
        $this->actor();

        $open = $this->reference('Which database?');
        $settled = $this->reference('Which cache?');

        $this->dispatch(new AnswerQuestionCommand($settled->id, AnswerQuestionData::new(answer: 'Redis')));

        DB::enableQueryLog();

        $cards = $this->domain(RecordCardRegistry::class)->cardsOf([$open, $settled]);

        // The questions, and the names of those who answered them.
        $this->assertCount(2, DB::getQueryLog());
        $this->assertInstanceOf(QuestionCardData::class, $cards[$open->toText()]);
        $this->assertSame(RecordCardStatus::Waiting, $cards[$open->toText()]->status);
        $this->assertSame(RecordCardStatus::Ended, $cards[$settled->toText()]->status);
        $this->assertSame(RecordMenu::referenceTo($open)->mark, $cards[$open->toText()]->contextMenu->get()->mark);
    }

    public function test_a_record_that_is_gone_and_one_of_a_type_without_a_card_have_none(): void
    {
        $this->actor();

        $gone = $this->reference('Which database?');

        $this->dispatch(new DeleteQuestionCommand($gone->id));

        $unknown = new RecordReference('note', $gone->id);

        $this->assertSame([], $this->domain(RecordCardRegistry::class)->cardsOf([$gone, $unknown]));
    }

    /**
     * The reference to a new question.
     */
    private function reference(string $title): RecordReference
    {
        return RecordReference::to(
            Question::class,
            $this->dispatch(
                new CreateQuestionCommand(CreateQuestionData::new(title: $title, context: 'It matters later.')),
            )->id,
        );
    }
}
