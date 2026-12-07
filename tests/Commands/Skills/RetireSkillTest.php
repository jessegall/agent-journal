<?php

declare(strict_types=1);

namespace Tests\Commands\Skills;

use App\Access\Dtos\OwnerAuthority;
use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\Contracts\CurrentActorSetter;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Domains\DomainRegistry;
use App\Skills\Commands\CreateSkill\CreateSkillCommand;
use App\Skills\Commands\RetireSkill\RetireSkillCommand;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SectionDraft;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Models\Skill;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestActorFactory;
use Tests\TestCase;

/**
 * Retiring a skill removes it from the list and keeps its revisions; another owner cannot retire it.
 */
#[TestsCommand(RetireSkillCommand::class)]
final class RetireSkillTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'skill_generations',
        'skill_requests',
        'skill_revisions',
        'skills',
        'number_groups',
        'shell_receipts',
    ];

    /**
     * Every installed domain, since the skills this test names come from them.
     */
    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 3));
    }

    public function test_retire_removes_the_skill_from_the_list_and_keeps_its_revisions(): void
    {
        $created = $this->as(
            7,
            new CreateSkillCommand(
                key: 'user-review-notes',
                requestId: 'create-1',
                draft: new SkillDraft('Review notes', 'Read.', [new SectionDraft('notes', 'Notes', 'Text.')], ''),
            ),
        );
        $this->as(7, new RetireSkillCommand(skill: $created->skillId, expectedRevision: 1, requestId: 'retire-1'));

        Artisan::call('skill:list', ['--json' => true]);
        $this->assertNotContains(
            'user-review-notes',
            array_column(json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR), 'key'),
        );
        $this->assertCount(1, array_values(Skill::query()->whereKey($created->skillId)->firstOrFail()->newestRevisions(10)->all()));
    }

    public function test_an_agent_cannot_retire_a_skill_it_does_not_own(): void
    {
        $created = $this->as(
            7,
            new CreateSkillCommand(
                key: 'user-review-notes',
                requestId: 'create-1',
                draft: new SkillDraft('Review notes', 'Read.', [new SectionDraft('notes', 'Notes', 'Text.')], ''),
            ),
        );

        $retire = new RetireSkillCommand(skill: $created->skillId, expectedRevision: 1, requestId: 'retire-1');

        $this->journal->owner()->agent('Planner')->actAs('Planner')->assertRefused(
            ActorNotAllowed::class,
            fn () => $this->journal->run($retire),
        );
    }

    /**
     * @param  Command<SkillRevisionResult>  $command
     */
    private function as(int $user, Command $command): SkillRevisionResult
    {
        $this->app->forgetScopedInstances();
        $this->app->make(CurrentActorSetter::class)->set(TestActorFactory::user($user), new OwnerAuthority('test'));

        return $this->app->make(CommandBus::class)->run($command)->get();
    }
}
