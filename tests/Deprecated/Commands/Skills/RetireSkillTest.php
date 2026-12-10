<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Skills;

use App\Deprecated\Access\Dtos\OwnerAuthority;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Skills\Commands\CreateSkill\CreateSkillCommand;
use App\Deprecated\Skills\Commands\RetireSkill\RetireSkillCommand;
use App\Deprecated\Skills\Data\SkillRevisionResult;
use App\Deprecated\Skills\Dtos\SectionDraft;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Models\Skill;
use Illuminate\Support\Facades\Artisan;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\TestCase;

/**
 * Retiring a skill removes it from the list and keeps its revisions.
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
                'create-1',
                'user-review-notes',
                new SkillDraft('Review notes', 'Read.', [new SectionDraft('notes', 'Notes', 'Text.')], ''),
            ),
        );
        $this->as(7, new RetireSkillCommand(skill: $created->skillId, expectedRevision: 1, requestId: 'retire-1'));

        Artisan::call('skill:list', ['--json' => true]);
        $this->assertNotContains(
            'user-review-notes',
            array_column(json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR), 'key'),
        );
        $haystack = Skill::query()->whereKey($created->skillId)->firstOrFail()->revisions;
        $this->assertCount(
            1,
            $haystack,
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
