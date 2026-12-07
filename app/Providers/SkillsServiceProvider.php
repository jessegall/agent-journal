<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\FileAccessPolicy as FileAccessPolicyContract;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Bus\FactCodecRegistry;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Skills\SkillRecipientResolver;
use App\Resolvers\Skills\StoredSkillsResolver;
use App\Sessions\Contracts\CurrentSession;
use App\Skills\CanonicalRenderer;
use App\Skills\ConditionTree;
use App\Skills\Contracts\SkillRepository as SkillRepositoryContract;
use App\Skills\Data\SkillRecipient;
use App\Skills\FileAccessPolicy;
use App\Skills\FileMarkdownExcerptReader;
use App\Skills\Policies\SkillPolicy;
use App\Skills\Repositories\SkillRepository;
use App\Skills\Repositories\Support\SkillCatalogue;
use App\Skills\SkillRegistry;
use App\Skills\SkillTablesExistenceCheck;
use App\Skills\Support\Reads\Contracts\MarkdownExcerptReader;
use App\Skills\Support\SkillReadCodec;
use App\Support\Reads\ReadOnlyRange;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\ServiceProvider;

/**
 * Keeps one registry of skill owners and one of named condition types for the application's life, builds the checked
 * catalogue and the evaluation guard once per request, and registers the skill console reads.
 */
final class SkillsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FileAccessPolicyContract::class, FileAccessPolicy::class);
        $this->app->bind(MarkdownExcerptReader::class, FileMarkdownExcerptReader::class);
        $this->app->scoped(ReadOnlyRange::class);

        $this->app->scoped(
            SkillRecipient::class,
            $this->authenticatedSkillRecipient(...),
        );

        $this->app->bind(SkillTablesExistenceCheck::class, $this->skillTables(...));

        $this->app->scoped(SkillRepositoryContract::class, $this->skillRepository(...));
    }

    public function boot(PolicyCatalogue $policies, FactCodecRegistry $codecs): void
    {
        $codecs->register(SkillReadCodec::class);

        // A fresh install and an edited skill reach new sessions without a hand-run refresh; an unchanged catalogue
        // reuses its generation.
        $this->callAfterResolving(
            Schedule::class,
            fn (Schedule $schedule) => $schedule->command('skill:refresh')->everyFiveMinutes()->withoutOverlapping(),
        );

        $policies->register('Core', new PolicyDefinition(
            SkillPolicy::class,
            [AccessType::Read, AccessType::CreateSkills, AccessType::EditSkills, AccessType::RetireSkills],
        ));

    }

    private function skillRepository(Application $app): SkillRepository
    {
        return new SkillRepository(fn () => $this->catalogue($app));
    }

    private function catalogue(Application $app): SkillCatalogue
    {
        $registry = $app->make(SkillRegistry::class);
        $renderer = $app->make(CanonicalRenderer::class);
        $conditions = $app->make(ConditionTree::class);
        $stored = ResolverFactory::make(StoredSkillsResolver::class);

        return SkillCatalogue::build($registry, $app, $renderer, $conditions, $stored);
    }

    /**
     * The skill recipient of the agent session that made this request.
     */
    private function authenticatedSkillRecipient(Application $app): SkillRecipient
    {
        $sessionId = $app->make(CurrentSession::class)->sessionId();
        $session = AgentSessionResolver::one($sessionId)->resolve();

        return SkillRecipientResolver::forSession($session)->resolve();
    }

    private function skillTables(Application $app): SkillTablesExistenceCheck
    {
        $schema = $app->make(DatabaseManager::class)->connection()->getSchemaBuilder();

        return new SkillTablesExistenceCheck(
            $schema,
            [
                'skills',
                'skill_revisions',
                'skill_requests',
                'skill_generations',
                'skill_refresh_requests',
                'disabled_skills',
                'profile_skills',
            ],
        );
    }
}
