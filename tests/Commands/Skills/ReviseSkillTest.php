<?php

declare(strict_types=1);

namespace Tests\Commands\Skills;

use App\Access\AccessConfiguration;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\CommandAdmissionRefused;
use App\Skills\Commands\CreateSkill\CreateSkillCommand;
use App\Skills\Commands\ReviseSkill\ReviseSkillCommand;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SectionDraft;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Exceptions\SkillRevisionConflict;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestActorFactory;
use Tests\Support\TestId;
use Tests\TestCase;
use Throwable;

/**
 * A revise gives the next revision and keeps the first readable, a restore appends an earlier revision's content as
 * the next one, and a revise against an old revision is refused naming the latest.
 */
#[TestsCommand(ReviseSkillCommand::class)]
final class ReviseSkillTest extends TestCase
{
    use CommitsHookRecords;

    private const string REVISION_CONFLICT = 'is at revision 2 now';

    private const array TABLES = [
        'skill_generations',
        'skill_requests',
        'skill_revisions',
        'skills',
        'number_groups',
        'shell_receipts',
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->actAsUserId(TestId::of(7));
    }

    public function test_create_gives_revision_1_and_revise_gives_2_keeping_1_readable(): void
    {
        $created = $this->runCommand(
            new CreateSkillCommand(key: 'user-review-notes', requestId: 'create-1', draft: $this->draft('First.')),
        );
        $revised = $this->runCommand(
            new ReviseSkillCommand('revise-1', $created->skillId, 1, $this->draft('Second.')),
        );

        $this->assertSame(1, $created->revision);
        $this->assertSame(2, $revised->revision);
        $this->assertTrue($revised->isPublicationPending);
        $this->assertSame(
            'First.',
            Skill::query()->whereKey(
                $created->skillId,
            )->firstOrFail()->revisions()->atRevision(1)->firstOrFail()->sections[0]->content,
        );
    }

    public function test_a_revise_against_an_old_revision_is_refused_naming_the_latest(): void
    {
        $created = $this->runCommand(
            new CreateSkillCommand(key: 'user-review-notes', requestId: 'create-1', draft: $this->draft('First.')),
        );
        $this->runCommand(
            new ReviseSkillCommand('revise-1', $created->skillId, 1, $this->draft('Second.')),
        );

        $this->assertRefused(
            SkillRevisionConflict::class,
            new ReviseSkillCommand('revise-2', $created->skillId, 1, $this->draft('Third.')),
            self::REVISION_CONFLICT,
        );
    }

    public function test_an_agent_is_refused_a_revision_and_nothing_is_written(): void
    {
        $this->app->instance(AccessConfiguration::class, TestActorFactory::accessSettings(7));
        $start = $this->journal->signedStart('Writer');
        $this->journal->actAsUserId(TestId::of(7));
        $created = $this->app->make(CommandBus::class)->run(
            new CreateSkillCommand(
                key: 'user-review-notes',
                requestId: 'create-1',
                draft: new SkillDraft('Review notes', 'Read.', [new SectionDraft('notes', 'Notes', 'Text.')], ''),
            ),
        )->get();

        $draft = new SkillDraft('Review notes', 'Read.', [new SectionDraft('notes', 'Notes', 'Other.')], '');
        $this->journal->assertRefused(
            CommandAdmissionRefused::class,
            fn () => $this->journal->runAsStart($start, new ReviseSkillCommand('revise-1', $created->skillId, 1, $draft)),
        );

        $this->assertSame(1, SkillRevision::query()->count());
    }

    public function test_restore_appends_the_old_content_as_a_new_revision(): void
    {
        $created = $this->runCommand(
            new CreateSkillCommand(key: 'user-review-notes', requestId: 'create-1', draft: $this->draft('First.')),
        );
        $this->runCommand(
            new ReviseSkillCommand('revise-1', $created->skillId, 1, $this->draft('Second.')),
        );
        $restored = $this->runCommand(
            new ReviseSkillCommand('restore-1', $created->skillId, 2, null, 1),
        );
        $skill = Skill::query()->whereKey($created->skillId)->firstOrFail();

        $this->assertSame(3, $restored->revision);
        $this->assertSame('First.', $skill->currentRevision()->firstOrFail()->sections[0]->content);
        $this->assertSame('Second.', $skill->revisions()->atRevision(2)->firstOrFail()->sections[0]->content);
    }

    private function draft(string $text): SkillDraft
    {
        return new SkillDraft(
            'Review notes',
            'Read before reviewing.',
            [new SectionDraft('notes', 'Notes', $text)],
            '',
        );
    }

    /**
     * @param  Command<SkillRevisionResult>  $command
     */
    private function runCommand(Command $command): SkillRevisionResult
    {
        return $this->app->make(CommandBus::class)->run($command)->get();
    }

    /**
     * @param  class-string<Throwable>  $refusal
     * @param  Command<SkillRevisionResult>  $command
     */
    private function assertRefused(string $refusal, Command $command, string $message = ''): void
    {
        try {
            $this->runCommand($command);
        } catch (Throwable $failure) {
            $this->assertInstanceOf($refusal, $failure);
            $this->assertStringContainsString($message, $failure->getMessage());

            return;
        }

        $this->fail("{$refusal} was not thrown.");
    }
}
