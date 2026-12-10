<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Domains\Bootstrappers\MorphAliasesBootstrapper;
use App\Domains\DomainRegistry;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\BindingRuleValidator;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\BoundaryValidator;
use Tests\Architecture\Support\NamesUsedAnywhere;
use Tests\Architecture\Support\NameType;
use Tests\Architecture\Support\NameUse;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Architecture\Support\PublicOwner;
use Tests\Architecture\Support\TableType;
use Tests\Architecture\Support\TableUse;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Architecture\Validators\TableUseValidator;
use Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain;
use Tests\Fixtures\Modules\Notes\Api\NoteValue;
use Tests\Fixtures\Modules\Notes\Contracts\NoteResolver;
use Tests\Fixtures\Modules\Notes\NoteRecordReader;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Fixtures\Modules\Notes\Providers\NotesServiceProvider;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A module outside the domain folder, registered beside the domains as a package would be, is discovered like a domain
 * and judged by every boundary check in both directions: what it uses, and what others use of it.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class RegisteredModuleTest extends TestCase
{
    public function test_a_registered_module_is_discovered_with_its_listeners_migrations_and_bindings(): void
    {
        $notes = $this->registry()->get('Notes');

        $this->assertContains($notes->listenerFolder(), $this->registry()->listenerFolders());
        $this->assertFileExists($notes->migrationFolder().'/2026_11_19_000001_create_module_notes.php');

        new MorphAliasesBootstrapper()($notes);
        $this->app->register(NotesServiceProvider::class);

        $this->assertInstanceOf(NoteRecordReader::class, $this->app->make(NoteResolver::class));
    }

    public function test_the_module_passes_every_boundary_validation(): void
    {
        $roots = $this->roots();
        $moduleFacts = ArchitectureTester::findingsByFile(
            TableUseValidator::class,
            [$this->registry()->get('Notes')->folder],
        );
        $files = array_keys($moduleFacts);
        $tableUses = TableUseValidator::usesIn($moduleFacts);

        $violations = [
            ...$this->boundaryValidator()->violations(NamesUsedAnywhere::usesIn($files, $roots)),
            ...$this->tableValidator()->violationsOf($this->tableFacts(), $tableUses),
            ...new BindingRuleValidator($this->publicOwners(), $files)->violations(),
        ];

        $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
    }

    public function test_the_module_and_the_domains_are_judged_in_both_directions(): void
    {
        $plansFile = base_path('domain/Plans/src/UsesNoteList.php');
        $notesFile = $this->registry()->get('Notes')->folder.'/UsesTasks.php';

        $names = $this->boundaryValidator()->violations([
            new NameUse($plansFile, 3, NoteValue::class, NameType::Type),
            new NameUse($notesFile, 4, 'Domain\Tasks\Models\Task', NameType::Type),
        ]);
        $tables = $this->tableValidator()->violationsOf($this->tableFacts(), [
            new TableUse($plansFile, 6, 'module_notes', TableType::Read),
            new TableUse($notesFile, 7, 'tasks', TableType::Read),
        ]);

        $actual = array_map(fn (Violation $violation) => $violation->key(), [...$names, ...$tables]);
        $this->assertSame([
            [3, ViolationType::UndeclaredDomain, NoteValue::class, 'Notes'],
            [4, ViolationType::UndeclaredDomain, 'Domain\Tasks\Models\Task', 'Tasks'],
            [6, ViolationType::OtherOwnersTable, 'module_notes', 'Notes'],
            [7, ViolationType::OtherOwnersTable, 'tasks', 'Tasks'],
        ], $actual);
    }

    private function registry(): DomainRegistry
    {
        $domainClasses = DomainRegistry::installedClasses(base_path());

        return DomainRegistry::from([...$domainClasses, DispatchFixtureDomain::class, NotesDomain::class]);
    }

    private function roots(): ProjectRootList
    {
        return ProjectRootList::fromComposer(base_path('composer.json'));
    }

    private function boundaryValidator(): BoundaryValidator
    {
        return new BoundaryValidator($this->registry()->all(), $this->roots());
    }

    private function tableValidator(): TableUseValidator
    {
        return new TableUseValidator();
    }

    /**
     * The facts of the project, the module and the dispatch fixture, which name the owners of the tables.
     *
     * @return array<string, list<mixed>>
     */
    private function tableFacts(): array
    {
        $notes = $this->registry()->get('Notes');
        $dispatch = $this->registry()->get('DispatchFixture');
        $paths = [...$this->tableValidator()->paths(),$notes->folder, $notes->migrationFolder(), $dispatch->folder];

        return ArchitectureTester::findingsByFile(TableUseValidator::class, $paths);
    }

    /**
     * @return list<PublicOwner>
     */
    private function publicOwners(): array
    {
        return [
            PublicOwner::core(),
            ...array_map(PublicOwner::fromDomain(...), $this->registry()->all()),
        ];
    }
}
