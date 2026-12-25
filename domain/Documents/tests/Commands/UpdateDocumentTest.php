<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Domains\Exceptions\WrittenTextRefused;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Events\DocumentUpdated;
use Domain\Documents\Resources\DocumentResource;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateDocumentCommand::class)]
final class UpdateDocumentTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SAMPLE_DOMAIN_BLUEPRINT_REVISED = '# Domain blueprint, revised';

    public function test_the_segments_given_change(): void
    {
        $document = $this->document();

        $this->recordEvents();

        $this->actor();

        $updated = $this->dispatch(
            new UpdateDocumentCommand(
                $document->id,
                UpdateDocumentData::new(body: self::SAMPLE_DOMAIN_BLUEPRINT_REVISED),
            ),
        );

        $this->assertSame(self::SAMPLE_DOMAIN_BLUEPRINT_REVISED, $updated->body->get());
        $this->assertRaised(DocumentUpdated::class);
    }

    public function test_a_text_change_keeps_a_revision_and_a_status_change_does_not(): void
    {
        $document = $this->document();
        $authenticatedActorId = $this->actor()->actorId();
        $revisedData = UpdateDocumentData::new(body: self::SAMPLE_DOMAIN_BLUEPRINT_REVISED);
        $settledData = UpdateDocumentData::fromDocumentStatus(DocumentStatus::Settled);

        $this->dispatch(new UpdateDocumentCommand($document->id, $revisedData));
        $this->dispatch(new UpdateDocumentCommand($document->id, $settledData));

        $this->assertDatabaseCount('document_revisions', 2);

        $this->assertDatabaseHas('document_revisions', [
            'document_id' => $document->id,
            'number' => 2,
            'body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED,
        ]);
    }

    public function test_each_save_of_an_agent_is_a_revision(): void
    {
        $document = $this->document();

        $this->asActor($this->agentActor(), function () use ($document): void {
            $this->write($document, 'First.');
            $this->write($document, 'Second.');
        });

        $this->assertDatabaseHas('document_revisions', ['number' => 2, 'body' => 'First.']);
        $this->assertDatabaseHas('document_revisions', ['number' => 3, 'body' => 'Second.']);
    }

    public function test_one_stretch_of_writing_of_a_user_is_one_revision_and_a_later_one_is_the_next(): void
    {
        $document = $this->document();

        $this->write($document, 'First.');
        $this->write($document, 'First. Second.');

        $this->assertDatabaseCount('document_revisions', 1);

        $this->travel(31)->minutes();
        $this->write($document, 'Later.');

        $this->assertDatabaseCount('document_revisions', 2);

        $this->assertDatabaseHas('document_revisions', [
            'number' => 1,
            'body' => 'First. Second.',
        ]);
    }

    public function test_a_user_who_goes_on_writing_stays_in_one_revision(): void
    {
        $document = $this->document();

        foreach (['First.', 'Second.', 'Third.'] as $body) {
            $this->travel(20)->minutes();
            $this->write($document, $body);
        }

        $this->assertDatabaseCount('document_revisions', 1);
    }

    public function test_another_change_of_the_document_does_not_make_its_revision_new_again(): void
    {
        $document = $this->document();

        $this->travel(25)->minutes();
        $this->dispatch(
            new UpdateDocumentCommand(
                $document->id,
                UpdateDocumentData::fromDocumentStatus(DocumentStatus::Settled),
            ),
        );

        $this->travel(10)->minutes();
        $this->write($document, 'Later.');

        $this->assertDatabaseCount('document_revisions', 2);
    }

    public function test_a_text_written_on_an_older_version_is_refused_and_changes_nothing(): void
    {
        $document = $this->document();
        $data = UpdateDocumentData::new(body: 'Mine.', textVersion: $document->textVersion);

        $this->asActor($this->newActor(), fn () => $this->write($document, 'Theirs.'));

        $this->assertThrows(
            fn () => $this->dispatch(new UpdateDocumentCommand($document->id, $data)),
            fn (WrittenTextRefused $refusal): bool => $refusal->getMessage() === WrittenTextRefused::changed(
                $document->title,
            )->getMessage(),
        );

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'body' => 'Theirs.',
        ]);
    }

    public function test_a_new_revision_keeps_the_text_it_replaces_also_while_the_actor_goes_on_writing(): void
    {
        $document = $this->document();

        $this->write($document, 'Theirs.');

        $this->dispatch(
            new UpdateDocumentCommand($document->id, UpdateDocumentData::new(body: 'Mine.'), isNewRevision: true),
        );

        $this->assertDatabaseHas('document_revisions', [
            'number' => 1,
            'body' => 'Theirs.',
        ]);

        $this->assertDatabaseHas('document_revisions', [
            'number' => 2,
            'body' => 'Mine.',
        ]);
    }

    private function write(DocumentResource $document, string $body): void
    {
        $this->dispatch(new UpdateDocumentCommand($document->id, UpdateDocumentData::new(body: $body)));
    }

    private function document(): DocumentResource
    {
        $this->actor();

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
}
