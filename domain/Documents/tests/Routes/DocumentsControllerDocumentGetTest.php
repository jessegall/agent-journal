<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use App\Records\Contracts\RecordRegistry;
use App\Support\RecordReference;
use Domain\Comments\Commands\PostComment\PostCommentCommand;
use Domain\Comments\Dtos\Support\CommentPosition;
use Domain\Comments\Support\Text\Dtos\TextRange;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Http\Layouts\Documents\DocumentsPageLayout;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner opens a document's page.
 */
#[TestsRoute('GET', 'documents.document')]
final class DocumentsControllerDocumentGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_document_opens_on_its_page_at_its_text_with_the_other_tabs_unread(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document', $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(DocumentsPageLayout::COMPONENT)
                ->where('record.page.title', 'Design')
                ->where('tab', 'text')
                ->has('record.actions')
                ->has('editing.status')
                ->has('documentText.blocks')
                ->has('commentContext.commentAddress')
                ->where('publicShare', false)
                ->has('comments.items')
                ->missing('feedbackChoices')
                ->missing('anchoredComments')
                ->missing('history')
                ->missing('details')
                ->etc());
    }

    public function test_sharing_selects_the_public_share_alone(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document', $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly('publicShare', fn (AssertableInertia $reload) => $reload
                ->where('publicShare', false)
                ->missing('documentText')
                ->missing('comments')
                ->missing('commentContext')
                ->missing('feedbackChoices')
                ->etc()));
    }

    public function test_opening_the_feedback_menu_selects_the_choices_alone(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document', $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly('feedbackChoices', fn (AssertableInertia $reload) => $reload
                ->has('feedbackChoices.recipients')
                ->has('feedbackChoices.address')
                ->missing('documentText')
                ->missing('comments')
                ->etc()));
    }

    public function test_the_body_and_the_comment_context_load_apart_from_the_header(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document', $call->parameters))
            ->assertInertia(function (AssertableInertia $page) use ($call): void {
                $page->reloadOnly('documentText', fn (AssertableInertia $reload) => $reload
                    ->has('documentText.blocks')
                    ->where('documentText.revision', '1')
                    ->missing('record')
                    ->missing('commentContext')
                    ->missing('comments')
                    ->etc());
                $page->reloadOnly('commentContext', fn (AssertableInertia $reload) => $reload
                    ->where('commentContext.comments.target', "doc {$call->parameters['document']}")
                    ->missing('documentText')
                    ->missing('comments')
                    ->etc());
                $page->reloadOnly('record', fn (AssertableInertia $reload) => $reload
                    ->has('record.tabs')
                    ->missing('documentText')
                    ->missing('editing')
                    ->etc());
            });
    }

    public function test_an_anchor_outside_the_comments_page_shows_after_a_bounded_lookup_and_a_foreign_revision_nothing(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();
        $document = $this->app->make(RecordRegistry::class)
            ->identify(RecordReference::of('doc', (int) $call->parameters['document']));
        $comment = $this->journal->run(new PostCommentCommand(
            $document,
            CommentPosition::inText(TextRange::lines('1', 1, 1)),
            'About the first line.',
            (string) Str::uuid(),
        ))->get();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document', [...$call->parameters, 'anchor' => $comment->id, 'revision' => 1]))
            ->assertInertia(function (AssertableInertia $page) use ($comment): void {
                $page->reloadOnly('anchoredComments', fn (AssertableInertia $reload) => $reload
                    ->where('anchoredComments.items.0.comment.id', $comment->id)
                    ->missing('comments')
                    ->missing('documentText')
                    ->etc());
            });

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document', [...$call->parameters, 'anchor' => $comment->id, 'revision' => 2]))
            ->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly('anchoredComments', fn (AssertableInertia $reload) => $reload
                ->where('anchoredComments.items', [])
                ->etc()));
    }

    public function test_a_document_it_cannot_read_replies_not_found_instead_of_sending_it_back_to_itself(): void
    {
        $this->arrangedCall();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document', ['document' => 99]))
            ->assertNotFound();
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(DocumentsDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        $document = $journal->run(
            new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjectFactory::local()->id),
        )->get();

        return RouteCall::as(Caller::User)
            ->parameters(['document' => $document->number]);
    }
}
