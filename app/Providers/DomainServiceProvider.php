<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\RecordPolicyMappings;
use App\Bus\Contracts\PipelineRunner;
use App\CoreCommands;
use App\CoreMcpTools;
use App\Domains\Bootstrap\Domain\DomainSwitches;
use App\Domains\Contracts\DomainAvailability as DomainAvailabilityContract;
use App\Domains\DomainAvailability;
use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use App\Mcp\Support\McpCatalogue;
use App\Search\SearchDiagnostics;
use App\Search\SearchSourceRegistry;
use App\Settings\CoreSettings;
use App\Settings\EmptySettingsDefinition;
use App\Settings\Setting\SettingRegistry;
use App\Shell\Rules\BuiltIn\BuiltInShellRules;
use App\Shell\ShellRuleRegistry;
use App\Skills\ConditionRegistry;
use App\Skills\CoreSkills;
use App\Skills\SkillRegistry;
use App\Support\Bootstrap\Psr4ClassNames;
use App\Support\CommandRegistry;
use App\Support\Files\Contracts\FileService;
use App\Support\Reflection\Contracts\ReflectorFactory;
use Illuminate\Container\Container;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Events\DiscoverEvents;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use SplFileInfo;

/**
 * Registers the domains of bootstrap/domains.php, their registry and the commands and settings they declare, and boots
 * each domain by running the bootstrappers it lists. Each settings definition is bound as the very object registered,
 * so injecting it gives the handles the settings registry knows.
 */
class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $registry = DomainRegistry::from($this->domainClasses());

        $this->app->instance(DomainRegistry::class, $registry);

        $this->app->booting(fn () => $this->registerDomainProviders($registry));

        $this->keepMigrationsOfUnbootedDomains($registry);

        $this->bindDomainDeclarations($registry);

        $this->bindDomainSettings($registry);

        $this->bindDomainSearch($registry);

        DiscoverEvents::guessClassNamesUsing(
            static fn (SplFileInfo $file) => Container::getInstance()
                ->make(Psr4ClassNames::class)
                ->classOf((string) $file->getRealPath()),
        );
    }

    /**
     * The domains' policies are registered during boot like Core's; once every provider has booted, the command and
     * settings registries, the MCP catalogue, the search sources and the record policy mappings are checked, so a
     * declaration the application cannot start with fails the boot whichever provider registered its policy.
     */
    public function boot(
        DomainRegistry $registry,
        PolicyCatalogue $policies,
    ): void {
        foreach ($registry->all() as $entry) {
            foreach ($entry->policies() as $policy) {
                $policies->register($entry->name, $policy);
            }

            // A domain's texts for agents sit in its own lang folder, under its name in snake case.
            $this->loadTranslationsFrom(dirname($entry->folder).'/lang', Str::snake($entry->name));
        }

        $this->app->booted($this->buildRegistries(...));

        foreach ($registry->all() as $entry) {
            $entry->boot($this->app);
        }
    }

    /**
     * @return list<string>
     */
    protected function domainClasses(): array
    {
        return DomainRegistry::bootedClasses($this->app->basePath());
    }

    /**
     * Each booted domain's own service providers, registered once every core provider is, so they boot after this
     * provider put the domains' models in the morph map; a domain that does not boot registers none.
     */
    private function registerDomainProviders(DomainRegistry $registry): void
    {
        foreach ($registry->all() as $entry) {
            foreach ($entry->providers() as $provider) {
                $this->app->register($provider);
            }
        }
    }

    /**
     * The schema stays whole whichever domains boot: an installed domain that does not boot still adds its migrations,
     * so every process of a test run shares one database shape.
     */
    private function keepMigrationsOfUnbootedDomains(DomainRegistry $registry): void
    {
        $booted = array_map(fn (DomainEntry $entry) => $entry->domain::class, $registry->all());
        $unbooted = array_diff(DomainRegistry::installedClasses($this->app->basePath()), $booted);

        // A domain that does not boot is never loaded: its package folder is named for it.
        foreach ($unbooted as $class) {
            $folder = $this->app->basePath('domain/'.DomainEntry::nameOf($class).'/database/migrations');
            $this->app->afterResolving('migrator', fn (Migrator $migrator) => $migrator->path($folder));
        }
    }

    /**
     * Core's MCP tools and resources first, then each domain's in bootstrap/domains.php order.
     */
    private function mcpCatalogue(DomainRegistry $registry, CommandRegistry $commands): McpCatalogue
    {
        $catalogue = new McpCatalogue($commands, $this->app->make(ReflectorFactory::class), $this->app);
        CoreMcpTools::registerIn($catalogue);
        $registry->registerMcpToolsIn($catalogue);

        return $catalogue;
    }

    private function settingRegistry(DomainRegistry $registry, DomainSwitches $switches): SettingRegistry
    {
        $journalName = (string) $this->app->make('config')->get('journal.installation.journal_name');
        $core = new CoreSettings($switches->groups(), $journalName);

        $settings = $registry->settingDeclarations($core);

        foreach ($settings->definitions() as $definition) {
            if (! $definition instanceof EmptySettingsDefinition) {
                $this->app->instance($definition::class, $definition);
            }
        }

        return $settings;
    }

    private function commandRegistry(DomainRegistry $registry, Application $app): CommandRegistry
    {
        return $registry->commandDeclarations(CoreCommands::owner(), $app->make(PipelineRunner::class));
    }

    private function bindDomainDeclarations(DomainRegistry $registry): void
    {
        $this->app->singleton(
            CommandRegistry::class,
            fn (Application $app) => $this->commandRegistry($registry, $app),
        );

        $this->app->singleton(
            McpCatalogue::class,
            fn (Application $app) => $this->mcpCatalogue($registry, $app->make(CommandRegistry::class)),
        );

        $this->app->singleton(
            ShellRuleRegistry::class,
            fn () => $registry->commandRules(new BuiltInShellRules()->rules()),
        );

        $this->app->singleton(
            SkillRegistry::class,
            fn () => SkillRegistry::of($registry->skillDeclarations(CoreSkills::owner())),
        );

        $this->app->singleton(
            ConditionRegistry::class,
            fn () => ConditionRegistry::of($registry->skillConditionDeclarations()),
        );
    }

    private function bindDomainSettings(DomainRegistry $registry): void
    {
        $this->app->singleton(
            DomainSwitches::class,
            fn () => $registry->domainSwitches($this->app->make(FileService::class)),
        );

        $this->app->singleton(
            SettingRegistry::class,
            fn () => $this->settingRegistry($registry, $this->app->make(DomainSwitches::class)),
        );

        $this->app->scoped(DomainAvailabilityContract::class, DomainAvailability::class);
    }

    private function bindDomainSearch(DomainRegistry $registry): void
    {
        $this->app->singleton(
            SearchSourceRegistry::class,
            fn () => SearchSourceRegistry::publishing($registry->searchableDeclarations()),
        );

        $this->app->bind(
            SearchDiagnostics::class,
            fn (Application $app) => new SearchDiagnostics($app->make('log')->channel('search')),
        );
    }

    private function buildRegistries(): void
    {
        $this->app->make(CommandRegistry::class);
        $this->app->make(SettingRegistry::class);
        $this->app->make(McpCatalogue::class);
        $this->app->make(SearchSourceRegistry::class);
        $this->app->make(RecordPolicyMappings::class)->assertResolved();
        $this->app->forgetScopedInstances();
    }
}
