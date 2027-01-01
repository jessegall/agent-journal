<?php

declare(strict_types=1);

namespace Tests\Http\Records;

use App\Engine\Actors\Commands\AddUser\AddUserCommand;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Sharing\PublicLinks;
use App\Http\Controllers\Records\PreviewShareController;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\ShareRecordDialog;
use App\Models\User;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(PreviewShareController::class)]
final class PreviewShareControllerTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsDocuments;

    private const int MOST_QUERIES = 9;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://journal.example.com']);

        Storage::fake('shared-copies');

        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, true));
    }

    public function test_the_file_shown_is_the_file_kept_for_the_person_and_a_new_preview_replaces_it(): void
    {
        $person = $this->actor();
        $document = $this->document("Text\u{200B} with ![p](https://elsewhere.example/p.png)");

        $first = $this->preview($document->id)->assertOk();
        $second = $this->preview($document->id)->assertOk();

        $copy = SharedCopy::query()->sole();

        $this->assertSame($second->json('copyId'), $copy->id);
        $this->assertMatchesRegularExpression('/^[0-7][0-9a-hjkmnp-tv-z]{25}$/', $copy->id);
        $this->assertStringContainsString("<title>{$copy->title->get()}</title>", $second->json('html'));
        $this->assertSame($person->actorId(), $copy->owner_actor_id);
        $this->assertSame($second->json('html'), Storage::disk('shared-copies')->get("{$copy->id}/1"));
        $this->assertSame(hash('sha256', $second->json('html')), $copy->digest);
        $this->assertSame($second->json('manifest'), $copy->manifest_hash);
        $this->assertNull($copy->approved_at);
        $this->assertCount(2, $second->json('omissions'));

        Storage::disk('shared-copies')->assertMissing("{$first->json('copyId')}/1");

        $this->assertStringContainsString('no-store', (string) $second->headers->get('Cache-Control'));
        $this->assertDatabaseMissing('request_log_entries', ['path' => '/share/preview']);
    }

    public function test_a_preview_asks_the_database_no_more_than_it_uses(): void
    {
        $this->actor();
        $document = $this->document();

        $asked = $this->questionsOf(fn () => $this->preview($document->id)->assertOk());

        $this->assertLessThanOrEqual(self::MOST_QUERIES, count($asked));
    }

    public function test_all_the_words_stand_beside_the_file_with_long_runs_shortened(): void
    {
        $this->actor();
        $spaces = str_repeat(' ', 400);
        $lines = str_repeat("\n", 400);
        $document = $this->document("```\nnote{$spaces}salary 9000{$lines}salary 8000\n```");

        $text = (string) $this->preview($document->id)->assertOk()->json('text');

        $this->assertStringContainsString("note salary 9000\n\nsalary 8000", $text);
    }

    public function test_the_full_name_of_a_user_who_is_mentioned_stays_off_the_page(): void
    {
        $this->makeOwner(User::ofActor($this->actor()));
        $this->dispatch(new AddUserCommand('Grace', 'Hopper', 'grace@example.com'));
        $document = $this->document('Ask @Grace Hopper about it.');

        $html = (string) $this->preview($document->id)->assertOk()->json('html');

        $this->assertStringNotContainsString('Hopper', $html);
    }

    public function test_a_draft_a_record_that_is_not_there_and_a_visitor_without_a_session_get_no_preview(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftDocumentCommand());

        $this->assertThrows(fn () => $this->preview($draft->id), NotFoundHttpException::class);
        $this->assertThrows(fn () => $this->preview('01kaaaaaaaaaaaaaaaaaaaaaaa'), NotFoundHttpException::class);

        Auth::forgetGuards();

        $this->assertThrows(fn () => $this->preview($draft->id), AuthenticationException::class);
        $this->assertDatabaseCount('shared_copies', 0);
    }

    public function test_while_public_links_are_off_the_dialog_says_so_and_there_is_no_preview(): void
    {
        $this->actor();
        $document = $this->document();

        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, false));

        $this->preview($document->id)->assertUnprocessable()->assertJsonPath('errors.form', __('core.share.refused.off'));
        $this->assertDatabaseCount('shared_copies', 0);
        $this->assertDialog(
            '/documents',
            DialogReferenceData::forRecord(ShareRecordDialog::class, "document:{$document->id}"),
            static fn (AssertableInertia $page) => $page->where('dialog.section.content.isOff', true),
        );
    }

    public function test_share_offers_the_public_link_of_a_published_document(): void
    {
        $this->actor();

        $document = $this->document();

        $this->assertDialog(
            '/documents',
            DialogReferenceData::forRecord(ShareRecordDialog::class, "document:{$document->id}"),
            static fn (AssertableInertia $page) => $page
                ->where('dialog.section.label', __('core.share.page.label'))
                ->where('dialog.section.content.awaitsPublishing', false),
        );
    }

    /**
     * Asks for the page of the document.
     */
    private function preview(string $documentId): TestResponse
    {
        $asked = [
            'type' => 'document',
            'id' => $documentId,
        ];

        return $this->post(route('records.share.preview'), $asked, ['Sec-Fetch-Site' => 'same-origin']);
    }
}
