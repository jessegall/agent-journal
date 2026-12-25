<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\RevisionTimeMigration;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(RevisionTimeMigration::class)]
final class RevisionTimeMigrationTest extends EngineTestCase
{
    use SeedsDocuments;

    public function test_the_newest_version_takes_the_time_of_its_text_and_an_earlier_one_that_it_was_made(): void
    {
        $this->actor();

        $made = now()->startOfSecond();
        $document = $this->document();

        $this->writeLater($document, 'Second text.');
        $this->travel(1)->hours();

        $settled = now()->startOfSecond();
        $data = UpdateDocumentData::fromDocumentStatus(DocumentStatus::Settled);

        $this->dispatch(new UpdateDocumentCommand($document->id, $data));

        $migration = new RevisionTimeMigration('document_revisions', 'documents', 'document_id');

        $migration->down();
        $migration->up();

        $times = Document::query()->findOrFail($document->id)->revisions()->oldest('number')->get()->map(
            static fn (DocumentRevision $revision): string => $revision->updated_at->toIso8601String(),
        );

        $this->assertSame([$made->toIso8601String(), $settled->toIso8601String()], $times->all());
    }

    /**
     * @param  string  $table
     */
    #[TestWith(['book_page_revisions'])]
    #[TestWith(['document_revisions'])]
    #[TestWith(['skill_revisions'])]
    #[TestWith(['user_instruction_revisions'])]
    public function test_every_version_of_a_text_says_when_it_was_written_in(string $table): void
    {
        $columns = array_column(Schema::getColumns($table), 'nullable', 'name');

        $this->assertFalse($columns['updated_at']);
    }
}
