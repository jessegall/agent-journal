<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Fixtures;

use Domain\Documents\Tests\TestCase;
use Tests\Support\RefreshHookDatabase;

/**
 * Documents written through the journal: each revision keeps its own author and body, an older one stays addressable,
 * and a draft's body survives until its editor closes it.
 */
final class DocumentFixturesTest extends TestCase
{
    private const string FIRST_BODY = 'First words.';

    private const string SECOND_BODY = 'Second words.';

    private const string DRAFT_BODY = 'Unsaved words.';

    use RefreshHookDatabase;

    public function test_each_revision_keeps_its_author_and_body_and_an_older_one_stays_addressable(): void
    {
        $documents = $this->journal->owner()->agent('Ada')->fixtures(DocumentFixtureBuilder::class)
            ->publishedDocument('Design', author: 'Owner', body: self::FIRST_BODY)
            ->revision('Design', author: 'Ada', body: self::SECOND_BODY);

        $documents->withDocument('Design', fn (TestDocument $document) => $document
            ->assertRevision(
                1,
                author: 'Owner',
                body: self::FIRST_BODY,
            )->assertRevision(2, author: 'Ada', body: self::SECOND_BODY))
            ->assertClosed('Design', editor: 'Ada', number: 2);
    }

    public function test_a_draft_keeps_its_body_until_its_editor_closes_it(): void
    {
        $documents = $this->journal->owner()->fixtures(DocumentFixtureBuilder::class)
            ->publishedDocument('Design', author: 'Owner', body: self::FIRST_BODY)
            ->draft('Design', editor: 'Owner', body: self::DRAFT_BODY);

        $documents->withDocument('Design', fn (TestDocument $document) => $document
            ->assertDraft(editor: 'Owner', body: self::DRAFT_BODY)->assertRevision(
                1,
                author: 'Owner',
                body: self::FIRST_BODY,
            ));
    }

    public function test_an_empty_document_has_no_revision_and_is_its_authors(): void
    {
        $document = $this->journal->owner()->agent('Ada')->fixtures(DocumentFixtureBuilder::class)
            ->emptyDocument('Notes', author: 'Ada')
            ->documentCalled('Notes');

        $this->assertSame(
            [$this->journal->agentCalled('Ada')->id, null],
            [$document->creator_id, $document->current_revision_id],
        );
    }

    public function test_the_revision_of_a_number_is_that_revision_of_the_document(): void
    {
        $body = self::SECOND_BODY;
        $documents = $this->journal->owner()->fixtures(DocumentFixtureBuilder::class)
            ->publishedDocument('Design', author: 'Owner', body: self::FIRST_BODY)
            ->revision('Design', author: 'Owner', body: $body);

        $revision = $documents->revisionOf('Design', 2);

        $this->assertSame(
            [$documents->documentCalled('Design')->id, $body],
            [$revision->document_id, $revision->body],
        );
    }

    public function test_an_editors_open_draft_is_found_by_the_documents_name(): void
    {
        $documents = $this->journal->owner()->fixtures(DocumentFixtureBuilder::class)
            ->publishedDocument('Design', author: 'Owner', body: self::FIRST_BODY)
            ->draft('Design', editor: 'Owner', body: self::DRAFT_BODY);

        $this->journal->assertResult(self::DRAFT_BODY, $documents->draftOf('Design', 'Owner')->body);
    }
}
