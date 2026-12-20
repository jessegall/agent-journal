<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Search;
use App\Http\Menus\Contracts\ContextMenuRegistry;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Events\DocumentDrafted;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DraftDocumentCommand::class)]
final class DraftDocumentTest extends EngineTestCase
{
    private const string TITLE = 'Harbour';

    public function test_a_draft_starts_empty_and_is_not_announced_as_a_document(): void
    {
        $actor = $this->actor();

        $this->recordEvents();

        $draft = $this->dispatch(new DraftDocumentCommand());

        $this->assertTrue($draft->body->isEmpty());
        $this->assertSame($actor->actorId(), $draft->drafterId->get());
        $this->assertRaised(DocumentDrafted::class);
        $this->assertNotRaised(DocumentCreated::class);
    }

    public function test_an_empty_draft_is_opened_again_and_a_written_one_is_not(): void
    {
        $this->actor();

        $first = $this->dispatch(new DraftDocumentCommand());

        $this->assertSame($first->id, $this->dispatch(new DraftDocumentCommand())->id);

        $this->write($first);

        $this->assertNotSame($first->id, $this->dispatch(new DraftDocumentCommand())->id);
    }

    public function test_each_user_gets_a_draft_of_their_own(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftDocumentCommand());

        $other = $this->asActor($this->newActor(), fn () => $this->dispatch(new DraftDocumentCommand()));

        $this->assertNotSame($draft->id, $other->id);
    }

    public function test_search_and_links_find_no_draft(): void
    {
        $this->actor();

        $draft = $this->write($this->dispatch(new DraftDocumentCommand()));
        $reference = RecordReference::to(Document::class, $draft->id);

        $this->assertSame([], app(Search::class)->find(new SearchQuery(self::TITLE, 10)));
        $this->assertTrue(app(RecordTypeRegistry::class)->findRecord($reference)->isEmpty());
    }

    public function test_only_its_drafter_sees_it_in_the_list_and_opens_it(): void
    {
        $this->actor();

        $draft = $this->write($this->dispatch(new DraftDocumentCommand()));

        $this->get(route('documents.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $draft->id));

        $this->actingAs($this->newActor());

        $this->get(route('documents.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0));

        $this->withExceptionHandling()->get(route('documents.show', $draft->id))->assertNotFound();
    }

    public function test_its_menu_and_its_file_are_there_for_its_drafter_alone(): void
    {
        $this->actor();

        $draft = $this->write($this->dispatch(new DraftDocumentCommand()));
        $reference = RecordReference::to(Document::class, $draft->id);
        $records = $this->app->make(RecordTypeRegistry::class);

        $download = route('records.download', [
            'type' => $reference->type,
            'id' => $reference->id,
        ]);

        $this->assertTrue($records->findShownRecord($reference)->isDefined());

        $request = new MenuRequest(RecordMenu::KEY, $reference->toText(), $this->current()->actor());
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray();

        $this->assertSame([], $menu['forms']);
        $this->assertSame(MenuGroupData::DELETE, array_last($menu['groups'])['key']);

        $this->get($download)->assertOk();

        $other = $this->newActor();

        $this->assertTrue($this->asActor($other, fn () => $records->findShownRecord($reference))->isEmpty());

        $this->withExceptionHandling()->actingAs($other)->get($download)->assertNotFound();
    }

    public function test_nobody_else_changes_it(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftDocumentCommand());

        $this->expectException(ModelNotFoundException::class);

        $this->asActor($this->newActor(), fn () => $this->write($draft));
    }

    public function test_nobody_else_deletes_it(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftDocumentCommand());

        $this->expectException(ModelNotFoundException::class);

        $this->asActor($this->newActor(), fn () => $this->dispatch(new DeleteDocumentCommand($draft->id)));
    }

    private function write(DocumentResource $draft): DocumentResource
    {
        return $this->dispatch(new UpdateDocumentCommand($draft->id, UpdateDocumentData::new(title: self::TITLE)));
    }
}
