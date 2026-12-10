<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Fixtures;

use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Enums\TextAnchorType;
use Domain\Comments\Support\Text\Dtos\TextRange;
use Domain\Comments\Tests\TestCase;
use Tests\Fixtures\Modules\Notes\Models\NotePage;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\InstallsNotesModule;

/**
 * A comment on lines posted through the journal keeps the version and lines it was posted on, even after the text it
 * points at changes, and counts only for its own target.
 */
final class CommentFixturesTest extends TestCase
{
    use CommitsHookRecords;
    use InstallsNotesModule;

    private const array TABLES = [
        'comment_anchors',
        'comments',
        'users',
        'agents',
        'agent_sessions',
        'inboxes',
        'inbox_members',
        'number_groups',
        'shell_receipts',
    ];

    /**
     * Comments with Rules, which the Notes test module this test writes its pages in requires.
     */
    protected static function bootedDomains(): array
    {
        return [
            ...DomainBoot::withRequirements(CommentsDomain::class),
            ...DomainBoot::requiredBy(NotesDomain::class),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->createNotesTables();
        $this->installNotesModule();
        $this->journal->agent('Writer', 'read-only-subagent')->owner();
    }

    protected function tearDown(): void
    {
        $this->dropNotesTables();

        parent::tearDown();
    }

    public function test_a_line_comment_keeps_its_version_and_lines_after_the_text_changes(): void
    {
        $body = 'All of it.';
        $page = NotePage::written("# Plan\nFirst line.\nSecond line.\n");
        $other = new RecordIdentity(NotePage::linkType(), NotePage::written("# Other\n")->id);
        $target = new RecordIdentity(NotePage::linkType(), $page->id);

        $comments = $this->journal->fixtures(CommentFixtureBuilder::class)
            ->textComment('Which', $target, 'Owner', 'Which lines?', TextRange::lines('1', 2, 3))
            ->recordComment('Whole', $target, 'Writer', $body);

        $page->forceFill(['text' => "# Plan\nA new first line.\n"])->save();

        $comments->assertAnchor('Which', $target, TextAnchorType::Lines, version: '1', lines: [2, 3])
            ->assertNoAnchor('Whole')
            ->assertComment('Whole', author: 'Writer', body: $body)
            ->assertCount($target, 2)
            ->assertCount($other, 0);

        $whole = $comments->commentCalled('Whole');

        $this->assertSame([$page->id, $body], [$whole->target_id, $whole->body]);
    }
}
