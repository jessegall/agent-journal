<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Domains\Exceptions\WrittenTextRefused;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Search;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Commands\PublishDocument\PublishDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Events\DocumentPublished;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(PublishDocumentCommand::class)]
final class PublishDocumentTest extends EngineTestCase
{
    private const string TITLE = 'Harbour';

    public function test_everybody_finds_it_once_it_is_published(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftDocumentCommand());

        $this->dispatch(new UpdateDocumentCommand($draft->id, UpdateDocumentData::new(title: self::TITLE)));

        $this->recordEvents();

        $published = $this->dispatch(new PublishDocumentCommand($draft->id));

        $this->assertTrue($published->drafterId->isEmpty());
        $this->assertRaised(DocumentPublished::class);
        $this->assertCount(1, app(Search::class)->find(new SearchQuery(self::TITLE, 10)));

        $this->actingAs($this->newActor());

        $this->get(route('documents.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $draft->id));
    }

    public function test_a_draft_without_a_title_is_refused(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftDocumentCommand());

        $this->expectExceptionObject(WrittenTextRefused::withoutTitle());

        $this->dispatch(new PublishDocumentCommand($draft->id));
    }
}
