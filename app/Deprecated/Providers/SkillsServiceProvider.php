<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Access\Contracts\FileAccessPolicy as FileAccessPolicyContract;
use App\Deprecated\Bus\FactCodecRegistry;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Resolvers\Skills\SkillRecipientResolver;
use App\Deprecated\Resolvers\Skills\StoredSkillsResolver;
use App\Deprecated\Sessions\Contracts\CurrentSession;
use App\Deprecated\Skills\CanonicalRenderer;
use App\Deprecated\Skills\ConditionTree;
use App\Deprecated\Skills\Contracts\SkillCatalogue as SkillCatalogueContract;
use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\FileAccessPolicy;
use App\Deprecated\Skills\FileMarkdownExcerptReader;
use App\Deprecated\Skills\SkillRegistry;
use App\Deprecated\Skills\SkillTablesProbe;
use App\Deprecated\Skills\Support\LazySkillCatalogue;
use App\Deprecated\Skills\Support\Reads\Contracts\MarkdownExcerptReader;
use App\Deprecated\Skills\Support\SkillCatalogue;
use App\Deprecated\Skills\Support\SkillReadCodec;
use App\Deprecated\Support\Reads\ReadOnlyRange;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\ServiceProvider;

/**
 * Keeps one registry of skill owners and one of named condition types for the application's life, builds the checked
 * catalogue and the evaluation guard once per request, and registers the skill console reads.
 *
 * @deprecated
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

        $this->app->bind(SkillTablesProbe::class, $this->skillTables(...));

        $this->app->scoped(SkillCatalogueContract::class, $this->skillRepository(...));
    }

    public function boot(FactCodecRegistry $codecs): void
    {
        $codecs->register(SkillReadCodec::class);

        // A fresh install and an edited skill reach new sessions without a hand-run refresh; an unchanged catalogue
        // reuses its generation.
        $this->callAfterResolving(
            Schedule::class,
            fn (Schedule $schedule) => $schedule->command('skill:refresh')->everyFiveMinutes()->withoutOverlapping(),
        );
    }

    private function skillRepository(Application $app): LazySkillCatalogue
    {
        return new LazySkillCatalogue(fn () => $this->catalogue($app));
    }

    private function catalogue(Application $app): SkillCatalogue
    {
        $registry = $app->make(SkillRegistry::class);
        $renderer = $app->make(CanonicalRenderer::class);
        $conditions = $app->make(ConditionTree::class);
        $stored = ResolverFactory::make(StoredSkillsResolver::class);

        return SkillCatalogue::build($registry, $app, $renderer, $conditions, $stored->resolve());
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

    private function skillTables(Application $app): SkillTablesProbe
    {
        $schema = $app->make(DatabaseManager::class)->connection()->getSchemaBuilder();

        return new SkillTablesProbe(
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
