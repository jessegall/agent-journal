<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Skills;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Skills\Commands\CreateSkill\CreateSkillCommand;
use App\Deprecated\Skills\Commands\RefreshSkills\RefreshSkillsCommand;
use App\Deprecated\Skills\CoreSkillCatalogue;
use App\Deprecated\Skills\Data\RefreshResult;
use App\Deprecated\Skills\Dtos\SectionDraft;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Dtos\SkillOwner;
use App\Deprecated\Skills\Enums\GenerationStatus;
use App\Deprecated\Skills\Models\SkillGeneration;
use App\Deprecated\Skills\SkillRegistry;
use App\Deprecated\Skills\SkillTablesProbe;
use Illuminate\Database\DatabaseManager;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Fixtures\Skills\Guide\BrokenGuideSkill;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * A refresh renders the catalogue as one immutable generation, reuses it when nothing changed, keeps the last good one
 * when a shipped skill is broken, and changes no session.
 */
#[TestsCommand(RefreshSkillsCommand::class)]
final class RefreshSkillsTest extends TestCase
{
    use CommitsHookRecords;

    private const string INVALID_SKILL = "Guide's skill journal-guide is invalid";

    private const array TABLES = [
        'skill_generations',
        'skill_requests',
        'skill_revisions',
        'skills',
        'number_groups',
        'shell_receipts',
        'profile_revisions',
        'profiles',
        'agent_sessions',
        'agents',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->installProfiles();
    }

    public function test_two_refreshes_without_changes_leave_one_generation(): void
    {
        $first = $this->refresh();
        $second = $this->refresh();

        $this->assertFalse($first->isReused);
        $this->assertTrue($second->isReused);
        $this->assertSame($first->generationId, $second->generationId);
        $this->assertSame(1, SkillGeneration::query()->count());
    }

    public function test_a_broken_shipped_skill_fails_its_generation_by_owner_and_key_and_the_last_stays_ready(): void
    {
        $ready = $this->refresh();
        $this->useOwners(
            ...[
                ...$this->installedOwners(),
                new SkillOwner('Guide', base_path('tests/Deprecated/Fixtures/Skills/Guide'), [BrokenGuideSkill::class], true),
            ],
        );

        $failed = $this->refresh();

        $this->assertNotNull($failed->failure);
        $this->assertStringContainsString(self::INVALID_SKILL, $failed->failure);
        $actual = SkillGeneration::query()->whereKey($failed->generationId)->firstOrFail()->status;
        $this->assertSame(
            GenerationStatus::Failed,
            $actual,
        );
        $latestReady = SkillGeneration::query()->inState(GenerationStatus::Ready)->newestFirst()->firstOrFail();
        $this->assertSame($ready->generationId, $latestReady->id);
    }

    public function test_a_stored_edit_stores_one_more_generation_and_changes_no_session_record(): void
    {
        $session = $this->start();
        $this->refresh();
        $before = self::attributesOf(AgentSessionResolver::one($session->id)->resolve());

        $this->journal->actAsUserId(TestId::of(7));
        $this->app->make(CommandBus::class)->run(
            new CreateSkillCommand(
                'create-1',
                'user-review-notes',
                new SkillDraft('Review notes', 'Read.', [new SectionDraft('notes', 'Notes', 'Text.')], ''),
            ),
        );

        $this->assertSame(1, SkillGeneration::query()->count());
        $this->refresh();
        $this->assertSame(2, SkillGeneration::query()->count());
        $this->assertSame($before, self::attributesOf(AgentSessionResolver::one($session->id)->resolve()));
    }

    public function test_refresh_before_migrating_says_the_tables_are_missing_and_changes_nothing(): void
    {
        $schema = $this->app->make(DatabaseManager::class)->connection()->getSchemaBuilder();
        $this->app->instance(SkillTablesProbe::class, new SkillTablesProbe(
            $schema,
            ['skill_generations', 'skill_tables_not_migrated'],
        ));

        $this->artisan('skill:refresh')
            ->expectsOutputToContain('The skills tables do not exist yet')
            ->assertFailed();

        $this->assertSame(0, SkillGeneration::query()->count());
    }

    public function test_the_command_prints_only_the_generation(): void
    {
        $this->artisan('skill:refresh')->expectsOutputToContain(' is ready.')->assertSuccessful();
        $this->artisan('skill:refresh')->expectsOutputToContain(' is unchanged.')->assertSuccessful();
    }

    private function refresh(): RefreshResult
    {
        $this->app->forgetScopedInstances();

        return $this->journal->asSystem(new RefreshSkillsCommand(), 'skill refresh')->get();
    }

    private function start(): AgentSession
    {
        return $this->journal->idleAgent('Main')->startSession('Main', 'Main')->sessionCalled('Main');
    }

    /**
     * @return list<SkillOwner>
     */
    private function installedOwners(): array
    {
        return $this->app->make(DomainRegistry::class)->skillDeclarations(CoreSkillCatalogue::owner());
    }

    private function useOwners(SkillOwner ...$owners): void
    {
        $this->app->instance(SkillRegistry::class, SkillRegistry::of(array_values($owners)));
    }

    /**
     * @return array<string, mixed>
     */
    private static function attributesOf(AgentSession $session): array
    {
        return $session->getAttributes();
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
