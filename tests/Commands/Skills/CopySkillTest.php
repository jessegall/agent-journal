<?php

declare(strict_types=1);

namespace Tests\Commands\Skills;

use App\Access\AccessConfiguration;
use App\Access\Dtos\OwnerAuthority;
use App\Actors\Contracts\CurrentActorSetter;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Domains\DomainRegistry;
use App\Skills\Commands\CopySkill\CopySkillCommand;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SkillKey;
use App\Skills\Models\Skill;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestActorFactory;
use Tests\TestCase;

/**
 * Copying a shipped skill snapshots its text and the digest of its source.
 */
#[TestsCommand(CopySkillCommand::class)]
final class CopySkillTest extends TestCase
{
    use CommitsHookRecords;

    private const string ASSIGNED_LINE = 'Find your plans with `plans_assigned`.';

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

    public function test_copying_journal_plans_snapshots_its_text_and_source_digest(): void
    {
        $source = $this->app->make(SkillRepository::class)->find(SkillKey::fromString('journal-plans'));
        $copied = $this->as(
            7,
            new CopySkillCommand(sourceKey: 'journal-plans', key: 'user-plans', requestId: 'copy-1'),
        );
        $revision = Skill::query()->whereKey($copied->skillId)->firstOrFail()->currentRevision()->firstOrFail();

        $this->assertSame(1, $copied->revision);
        $this->assertSame('journal-plans', $revision->source_key);
        $this->assertSame($source->rendered->digest, $revision->source_digest);
        $this->assertStringContainsString(
            self::ASSIGNED_LINE,
            (string) $revision->sections[0]->content,
        );
        $this->assertEquals($source->condition->toArray(), $revision->condition->toArray());
    }

    public function test_editing_a_shipped_skill_offers_a_copy(): void
    {
        $this->app->instance(AccessConfiguration::class, TestActorFactory::accessSettings(7));

        $this->artisan('skill:edit', ['number' => 'journal-plans', '--expected-revision' => 1, '--body' => 'Mine.'])
            ->expectsOutputToContain('copy it to a user- key')
            ->assertFailed();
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
