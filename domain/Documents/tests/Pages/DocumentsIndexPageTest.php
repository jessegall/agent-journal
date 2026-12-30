<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Http\Actions\ReaderActionAddress;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Http\Pages\DocumentsIndexPage;
use Domain\Documents\Resources\DocumentResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(DocumentsIndexPage::class)]
final class DocumentsIndexPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    public function test_the_documents_show_newest_number_first(): void
    {
        $this->document();

        $newest = $this->document();

        $this->get('/documents')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Documents')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_the_list_reads_no_text_of_a_document(): void
    {
        $this->document();

        $queries = $this->queriesOn('documents', fn (): mixed => $this->get('/documents')->assertOk());
        $lists = array_filter($queries, str_contains(?, 'order by "number"'));

        $this->assertNotEmpty($lists);

        foreach ($lists as $query) {
            $this->assertStringStartsNotWith('select *', $query);
            $this->assertStringNotContainsString('"body"', $query);
        }
    }

    /**
     * A document of a new user, who looks from now on.
     */
    private function document(): DocumentResource
    {
        $this->actor();

        return $this->written();
    }

    /**
     * A document of whoever acts now.
     */
    private function written(): DocumentResource
    {
        return $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(
                    title: 'Domain blueprint',
                    abstract: 'How every domain is built.',
                    body: '# Domain blueprint',
                ),
            ),
        );
    }

    public function test_a_search_says_how_many_it_found_in_how_many_groups(): void
    {
        $this->actor();

        $this->document();

        $this->get('/documents?search=zzz')->assertInertia(
            fn (AssertableInertia $page) => $page->where('results.found', '0 found · 0 groups'),
        );

        $this->get('/documents')->assertInertia(
            fn (AssertableInertia $page) => $page->where('results.found', null),
        );
    }

    public function test_a_document_names_who_it_is_shared_with(): void
    {
        $this->actor();

        $document = $this->document();
        $accountId = $this->codexAccount('Agents');
        $first = $this->agentOn($accountId);

        $this->share($document, $first);
        $this->assertSharedWith(__('core.list.shared_with.one', ['name' => $first->name]));

        $this->share($document, $this->agentOn($accountId));

        $this->assertSharedWith(__('core.list.shared_with.more', [
            'name' => $first->name,
            'count' => 1,
        ]));
    }

    /**
     * @param  DocumentResource  $document
     * @param  Actor  $actor
     * @return void
     */
    private function share(DocumentResource $document, Actor $actor): void
    {
        $audience = Audience::ofActor($actor->actorId());

        $this->dispatch(new ShareRecordCommand("document:{$document->id}", $audience));
    }

    /**
     * @param  string  $words
     * @return void
     */
    private function assertSharedWith(string $words): void
    {
        $this->get('/documents')->assertInertia(
            fn (AssertableInertia $page) => $page->where('results.items.0.sharedWith', $words),
        );
    }

    public function test_the_page_and_its_empty_state_offer_its_new_action(): void
    {
        $this->actor();

        $this->get(route('documents.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landingCards.0.line', __('documents.landing.way_line'))
            ->where(
                'frame.actions.primary.href',
                ReaderActionAddress::withoutRecord(DraftDocumentCommand::class, ReaderActionAddress::QUIET),
            )
            ->where('frame.forms', [])
            ->where('frame.menu.key', 'page'));
    }
}
