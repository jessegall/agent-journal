<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Http\Actions\ReaderActionAddress;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Http\Pages\DocumentsIndexPage;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[PageTest(DocumentsIndexPage::class)]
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

    public function test_the_documents_stand_under_the_chat_of_whoever_wrote_them(): void
    {
        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();
        $chat = $this->domain(InboxesApi::class)->createFor($user, 'Spring stock', [$user, $parent]);

        $ofUser = $this->written();
        $ofParent = $this->asActor($parent, $this->written(...));
        $ofChild = $this->asActor($child, $this->written(...));

        $this->get('/documents')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.groups', fn (Collection $groups): bool => $groups->pluck('total', 'label')->all() === [
                __('core.list.owner_groups.users') => 1,
                'Spring stock' => 2,
            ])
            ->where('results.groups.1.key', $chat->id)
            ->where('results.groups.1.detail', $parent->name)
            ->where('results.items', fn (Collection $items): bool => $items->pluck('ownerGroup', 'key')->all() === [
                $ofUser->id => 'users',
                $ofChild->id => $chat->id,
                $ofParent->id => $chat->id,
            ])
            ->where('results.items', fn (Collection $items): bool => $items->pluck('line')->all() === [
                "You · {$this->lineOf($ofUser)}",
                "{$child->name} · {$this->lineOf($ofChild)}",
                $this->lineOf($ofParent),
            ]));
    }

    public function test_a_chosen_chat_shows_its_documents_and_those_shared_with_its_agent(): void
    {
        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();
        $other = $this->agentOn($this->codexAccount('Others'));
        $chat = $this->domain(InboxesApi::class)->createFor($user, 'Spring stock', [$user, $parent]);

        $this->domain(InboxesApi::class)->createFor($user, 'Delivery days', [$user, $other]);

        $ofUser = $this->written();
        $ofChild = $this->asActor($child, $this->written(...));
        $ofSecond = $this->asActor($other, $this->written(...));

        $this->asActor($other, $this->written(...));

        $this->share($ofUser, $parent);
        $this->share($ofSecond, $parent);

        $this->get("/documents?chat={$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.total', 3)
            ->where('results.groups', fn (Collection $groups): bool => $groups->pluck('total', 'label')->all() === [
                'Spring stock' => 1,
                "Shared with {$parent->name}" => 2,
            ])
            ->where('results.items', fn (Collection $items): bool => $items->pluck('line', 'key')->all() === [
                $ofChild->id => "{$child->name} · {$this->lineOf($ofChild)}",
                $ofSecond->id => "Delivery days · {$this->lineOf($ofSecond)}",
                $ofUser->id => "You · {$this->lineOf($ofUser)}",
            ])
            ->where('landing.line', '1 in this chat · 2 shared')
            ->where('filters.owners.choices', fn (Collection $choices): bool => $choices->pluck('count', 'label')
                ->all() === [
                    'All chats' => 4,
                    'Users' => 1,
                    'Delivery days' => 2,
                    'Spring stock' => 1,
                ])
            ->where('filters.owners.choices.0.isCurrent', false)
            ->where('filters.owners.choices.3.isCurrent', true));
    }

    public function test_the_landing_page_counts_the_chats_and_shows_what_changed_last(): void
    {
        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agents'));

        $this->domain(InboxesApi::class)->createFor($user, 'Spring stock', [$user, $agent]);

        $document = $this->asActor($agent, $this->written(...));

        $this->get('/documents')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.line', '1 document · 1 chat')
            ->where('landing.sections.0.title', __('core.list.owner_landing.last_changed'))
            ->where('landing.sections.0.lines.0.line', "Spring stock · {$this->lineOf($document)}"));
    }

    public function test_what_a_deleted_agent_left_can_be_handed_over_at_once(): void
    {
        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agents'));

        $this->domain(InboxesApi::class)->createFor($user, 'Winter sale', [$user, $agent]);

        $this->asActor($agent, $this->written(...));
        $this->asActor($agent, $this->written(...));

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));

        $this->get('/documents')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.groups.0.label', 'Winter sale')
            ->where('results.groups.0.isGone', true)
            ->where('results.groups.0.handOver.label', __('core.receivers.hand_over.all', ['count' => 2]))
            ->where('results.groups.0.handOver.dialog.recordId', "document:{$agent->actorId}"));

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
     * The line under the title of the document.
     */
    private function lineOf(DocumentResource $document): string
    {
        return Document::query()->whereKey($document->id)->sole()->numberLine();
    }

    /**
     * @return void
     */
    private function share(DocumentResource $document, Actor $actor): void
    {
        $audience = Audience::ofActor($actor->actorId());

        $this->dispatch(new ShareRecordCommand("document:{$document->id}", $audience));
    }

    /**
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
            ->where('landing.ways.0.line', __('documents.landing.way_line'))
            ->where(
                'frame.actions.primary.href',
                ReaderActionAddress::withoutRecord(DraftDocumentCommand::class, ReaderActionAddress::QUIET),
            )
            ->where('frame.forms', [])
            ->where('frame.menu.key', 'page'));
    }
}
