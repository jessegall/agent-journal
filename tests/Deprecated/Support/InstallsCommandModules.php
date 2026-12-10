<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Bus\CommandOwner;
use App\Deprecated\Bus\Contracts\PipelineRunner;
use App\Deprecated\Bus\MiddlewareDeclaration;
use App\Deprecated\CoreCommandCatalogue;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Domains\DomainEntry;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Records\Numbers\NumberedTypeRegistry;
use App\Deprecated\Support\CommandRegistry;
use Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Fixtures\Modules\Notes\Support\CommandStepLog;
use Tests\Fixtures\Modules\NumberAllocation\NumberAllocationDomain;
use Tests\Deprecated\Support\DomainBoot;

/**
 * Installs the dispatch, ledger and notes test modules on the command bus, optionally with extra middleware on Notes, as a
 * deploy would: the registry rebuilt from the domains and the request's bus built afresh.
 */
trait InstallsCommandModules
{
    /**
     * The test modules a test installs in place of the booted domains' commands.
     */
    private const string NOTES_COMMANDS_MIGRATION = 'tests/Deprecated/Fixtures/Modules/Notes/database/migrations/'
        .'2026_11_19_000004_create_module_note_commands.php';

    private const array MODULES = [
        DispatchFixtureDomain::class,
        NumberAllocationDomain::class,
        NotesDomain::class,
    ];

    /**
     * The booted domains the test modules require, such as Rules for Notes, which a test of them boots beside core.
     *
     * @return list<class-string<Domain>>
     */
    protected static function moduleRequirements(): array
    {
        $required = array_merge(...array_map(fn (string $module) => new $module()->requires(), self::MODULES));

        return array_values(array_diff(DomainBoot::withRequirements(...$required), self::MODULES));
    }

    protected function installCommandModules(MiddlewareDeclaration ...$extraNotesMiddleware): CommandStepLog
    {
        return $this->installCommandModulesRequiring([], ...$extraNotesMiddleware);
    }

    /**
     * The test modules with Notes also requiring the named owners, as a test middleware that names another owner's
     * exported command needs.
     *
     * @param  list<string>  $alsoRequired  owner names, such as Plans
     */
    protected function installCommandModulesRequiring(
        array $alsoRequired,
        MiddlewareDeclaration ...$extraNotesMiddleware,
    ): CommandStepLog {
        $this->installCommandRegistry($alsoRequired, ...$extraNotesMiddleware);
        $this->createModuleRecords();

        return $this->app->make(CommandStepLog::class);
    }

    /**
     * Makes the table the test modules' commands write to as a test sets up, so a test that empties it finds it.
     */
    protected function setUpInstallsCommandModules(): void
    {
        $this->createModuleRecords();
    }

    private function createModuleRecords(): void
    {
        $migration = require base_path(self::NOTES_COMMANDS_MIGRATION);
        $migration->up();
    }

    /**
     * The command registry with the test modules, and nothing in the database.
     *
     * @param  list<string>  $alsoRequired
     */
    protected function installCommandRegistry(
        array $alsoRequired = [],
        MiddlewareDeclaration ...$extraNotesMiddleware,
    ): void {
        $domains = $this->domainsWith(...self::MODULES);
        $this->app->instance(DomainRegistry::class, $domains);
        $owners = array_map(fn (DomainEntry $entry) => $entry->commandOwner(), $domains->all());
        $owners = array_map(fn (CommandOwner $owner) => $owner->domainClass === NotesDomain::class
            ? new CommandOwner(
                $owner->name,
                $owner->namespace,
                $owner->domainClass,
                $owner->commands,
                [...$owner->middleware, ...array_values($extraNotesMiddleware)],
                [...$owner->requires, ...$alsoRequired],
            )
            : $owner, $owners);

        $commandRegistry = CommandRegistry::from(
            [CoreCommandCatalogue::owner(), ...$owners],
            $this->app->make(PipelineRunner::class),
        );
        $this->app->instance(CommandRegistry::class, $commandRegistry);
        $this->app->forgetScopedInstances();
    }

    /**
     * Boots test modules beside the domains of bootstrap/domains.php, as the application boots a domain: the command
     * registry with their commands, then each module's own bootstrappers, then the numbered models checked.
     *
     * @param  class-string  ...$moduleClasses
     */
    protected function bootModules(string ...$moduleClasses): void
    {
        $domains = $this->domainsWith(...$moduleClasses);
        $this->app->instance(DomainRegistry::class, $domains);
        $commandDeclarations = $domains->commandDeclarations(
            CoreCommandCatalogue::owner(),
            $this->app->make(PipelineRunner::class),
        );
        $this->app->instance(CommandRegistry::class, $commandDeclarations);

        foreach ($moduleClasses as $moduleClass) {
            DomainEntry::fromClass($moduleClass)->boot($this->app);
        }

        $this->app->make(NumberedTypeRegistry::class)->validateDeclarations();
        $this->app->forgetScopedInstances();
    }

    /**
     * @param  class-string  ...$moduleClasses
     */
    /**
     * The domains the test boots, beside the test modules.
     */
    private function domainsWith(string ...$moduleClasses): DomainRegistry
    {
        return DomainRegistry::from([...static::bootedDomains(), ...array_values($moduleClasses)]);
    }
}
