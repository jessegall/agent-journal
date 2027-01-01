<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsDomain;
use Domain\TestExtension\Http\Pages\NotesWaitingPage;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

/**
 * A page outside a chat answers a question and refuses a change with a reason.
 */
#[TestSubject(NotesWaitingPage::class)]
#[RequiresOptionalDomain(QuestionsDomain::class)]
#[RequiresOptionalDomain(IntegrationsDomain::class)]
final class NotesWaitingPageTest extends EngineTestCase
{
    use SeedsChanges;
    use SwitchesPages;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_each_record_is_decided_on_in_place_and_only_its_card_comes_back(): void
    {
        Http::fake();

        $change = $this->preparedChange();

        $questionId = $this->asActor($this->agent, function (): string {
            $this->workInRun($this->agent, $this->chatId);

            return $this->dispatch(new CreateQuestionCommand(CreateQuestionData::new('Release it?', 'Ready.')))->id;
        });

        $question = Question::query()->findOrFail($questionId);

        $url = route('test-notes.waiting', [
            'first' => RecordReference::of($question)->toText(),
            'second' => RecordReference::of($change)->toText(),
        ]);

        $this->get($url)->assertInertia(static fn (AssertableInertia $page) => $page->component('test-notes/Waiting')->etc());

        $this->app->forgetScopedInstances();

        $shown = $this->openWhole($url);

        $this->app->forgetScopedInstances();

        $replyUrl = $shown['props']['firstCards'][0]['question']['answerUrl'];
        $replied = $this->press($shown, 'post', $replyUrl, ['answer' => 'Yes'])->assertOk()->json('props');

        $this->assertSame(QuestionStatus::Answered, $question->fresh()->status);
        $this->assertFalse($replied['firstCards'][0]['question']['isOpen']);
        $this->assertArrayNotHasKey('secondCards', $replied);

        $this->app->forgetScopedInstances();

        $refuseUrl = $shown['props']['secondCards'][0]['decision']['refuse']['href'];
        $refused = $this->press($shown, 'post', $refuseUrl, ['reason' => 'Not yet'])->assertOk()->json('props');

        $this->assertSame(IntegrationChangeStatus::Refused, $change->fresh()->status);
        $this->assertSame('ended', $refused['secondCards'][0]['status']);
        $this->assertArrayNotHasKey('firstCards', $refused);

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($this->chatId)->last(1));

        $this->assertStringContainsString('Not yet', $messages->last()->body);
    }

    public function test_a_question_that_shows_a_file_stands_on_the_page_with_it(): void
    {
        Storage::fake('uploads');

        $file = UploadedFile::fake()->createWithContent('plan.txt', 'Read me');

        $change = $this->preparedChange();
        $upload = $this->dispatch(new CreateUploadCommand($this->chatId, CreateUploadData::new($file)));

        $data = CreateQuestionData::new(
            title: 'Use this plan?',
            context: 'Ready.',
            shows: [[
                'record' => "upload:{$upload->id}",
                'name' => 'Plan',
            ]],
        );

        $questionId = $this->dispatch(new CreateQuestionCommand($data))->id;

        $url = route('test-notes.waiting', [
            'first' => RecordReference::of(Question::query()->findOrFail($questionId))->toText(),
            'second' => RecordReference::of($change)->toText(),
        ]);

        $card = $this->openWhole($url)['props']['firstCards'][0];

        $this->assertTrue($card['question']['isJudged']);
        $this->assertSame(route('questions.shown', [$questionId, 1, 0]), $card['question']['shows'][0]['href']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
