<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\RecordMenu;
use Domain\Chat\ChatDomain;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\QuestionCardData;
use Domain\Questions\Models\Question;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Fixtures\DockCards\BookmarksDomain;
use Tests\Fixtures\DockCards\CreateBookmarkCommand;
use Tests\Fixtures\DockCards\CreateBookmarkData;

#[Tests(RecordCardRegistry::class)]
final class RecordCardRegistryTest extends EngineTestCase
{
    public function test_the_cards_of_all_records_of_a_type_are_read_at_once(): void
    {
        $this->actor();

        $open = $this->reference('Which database?');
        $settled = $this->reference('Which cache?');

        $this->dispatch(new AnswerQuestionCommand($settled->id, AnswerQuestionData::new(answer: 'Redis')));

        DB::enableQueryLog();

        $cards = $this->domain(RecordCardRegistry::class)->cardsOf([$open, $settled]);

        $this->assertCount(1, DB::getQueryLog());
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

    public function test_a_domain_beside_chat_docks_its_card_in_the_chat_its_agent_works_in(): void
    {
        $this->migrateBookmarks();

        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);

        $this->workInRun($actor, $chat->id);
        $this->dispatch(new CreateBookmarkCommand(CreateBookmarkData::from(['title' => 'Later'])));

        $this->assertSame(1, DockItem::query()->openIn($chat->id)->count());
    }

    public function test_without_chat_the_domain_boots_and_makes_its_record(): void
    {
        $withoutChat = array_values(array_diff(config('journal.domains'), [ChatDomain::class]));

        config(['journal.domains' => $withoutChat]);

        $this->app->forgetInstance(DomainRegistry::class);

        $this->migrateBookmarks();
        $this->actor();
        $this->dispatch(new CreateBookmarkCommand(CreateBookmarkData::from(['title' => 'Later'])));

        $this->assertDatabaseHas('fixture_bookmarks', ['title' => 'Later']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [BookmarksDomain::class];
    }

    /**
     * Makes the table of the bookmarks fixture domain.
     */
    private function migrateBookmarks(): void
    {
        $this->artisan('migrate', [
            '--path' => base_path('tests/Fixtures/DockCards/migrations'),
            '--realpath' => true,
        ]);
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
