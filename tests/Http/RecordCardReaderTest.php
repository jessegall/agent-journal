<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Records\RecordReference;
use App\Engine\Records\ReloadSignalReader;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\RecordCardStatus;
use App\Http\Menus\RecordMenu;
use App\Http\RecordCards\Exceptions\RecordCardRefused;
use App\Http\RecordCards\RecordCardReader;
use App\Http\RecordCards\RecordCardRegistry;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\QuestionCardData;
use Domain\Questions\Http\QuestionCard;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsApi;
use Illuminate\Support\Facades\DB;

#[Tests(RecordCardReader::class)]
final class RecordCardReaderTest extends EngineTestCase
{
    public function test_the_cards_of_all_records_of_a_type_are_read_at_once(): void
    {
        $this->actor();

        $open = $this->reference('Which database?');
        $settled = $this->reference('Which cache?');

        $this->domain(QuestionsApi::class)->answer($settled->id, AnswerQuestionData::from(['answer' => 'Redis']));

        DB::enableQueryLog();

        $cards = $this->domain(RecordCardReader::class)->cardsOf([$open, $settled]);

        $this->assertCount(1, DB::getQueryLog());
        $this->assertInstanceOf(QuestionCardData::class, $cards[$open->toText()]);
        $this->assertSame(RecordCardStatus::Waiting, $cards[$open->toText()]->status);
        $this->assertSame(RecordCardStatus::Ended, $cards[$settled->toText()]->status);
        $this->assertSame(RecordMenu::markOfReference($open), $cards[$open->toText()]->contextMenu);
    }

    public function test_a_record_that_is_gone_and_one_of_a_type_without_a_card_have_none(): void
    {
        $this->actor();

        $gone = $this->reference('Which database?');

        $this->domain(QuestionsApi::class)->delete($gone->id);

        $unknown = new RecordReference('note', $gone->id);

        $this->assertSame([], $this->domain(RecordCardReader::class)->cardsOf([$gone, $unknown]));
    }

    public function test_a_second_card_for_a_type_is_refused(): void
    {
        $registry = new RecordCardRegistry($this->domain(ReloadSignalReader::class));

        $registry->add(QuestionCard::class);

        $this->assertThrows(fn () => $registry->add(QuestionCard::class), RecordCardRefused::class);
    }

    /**
     * The reference to a new question.
     */
    private function reference(string $title): RecordReference
    {
        $data = CreateQuestionData::from(['title' => $title, 'context' => 'It matters later.']);

        return RecordReference::to(Question::class, $this->domain(QuestionsApi::class)->create($data)->id);
    }
}
