<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Domains\DomainRegistry;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Architecture\Validators\DomainDeclarationValidator;
use Tests\Fixtures\Declarations\Good\GoodDomain;
use Tests\Fixtures\Declarations\Wrong\WrongDomain;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Domain classes, the files outside every domain, namespaces inside domain folders and the shared places: the domain
 * foundation and Core in app.
 * It does not see edits inside the listed starter-kit files beyond the domain names they use.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class DomainDeclarationTest extends TestCase
{
    private const string STARTER_KIT_REASON = 'is starter-kit code that uses Tests\\Fixtures\\Declarations\\Good\\GoodItem of Good; starter-kit code may use no domain';

    public function test_the_real_app_declares_everything_where_it_belongs(): void
    {
        $violations = ArchitectureTester::findingsOf(DomainDeclarationValidator::class);

        $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
    }

    public function test_a_domain_class_too_deep_or_misnamed_behind_an_abstract_base_fails(): void
    {
        $rules = new DomainDeclarationValidator('Tests\Fixtures\Declarations');
        $paths = [$this->fixture('Good'), $this->fixture('Deep'), $this->fixture('Based')];

        $violations = $this->violationsOf($rules, $paths, ViolationType::MisnamedDomainClass);

        $actual = array_map(fn (Violation $violation) => $violation->subject, $violations);
        sort($actual);
        $this->assertSame([
            'Tests\\Fixtures\\Declarations\\Based\\ConcreteBased',
            'Tests\\Fixtures\\Declarations\\Deep\\Inner\\InnerDomain',
        ], $actual);
    }

    public function test_a_file_outside_domains_and_not_on_the_starter_kit_list_fails(): void
    {
        $listed = $this->fixture('App/Http/Listed.php');
        $rules = new DomainDeclarationValidator(
            judgedFolders: [$this->fixture('App'), $this->fixture('Shared')],
            sharedFolders: [$this->fixture('Shared')],
            listedFiles: [$listed],
        );
        $paths = [$this->fixture('App'), $this->fixture('Shared'), $this->fixture('Good'), $this->fixture('Wrong')];

        $violations = $this->violationsOf($rules, $paths, ViolationType::FileOutsideDomains);

        $expected = [$this->fixture('App/Http/NewController.php')];
        $actual = array_map(fn (Violation $violation) => $violation->file, $violations);
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_starter_kit_code_can_use_no_domain(): void
    {
        $listed = $this->fixture('App/Http/Listed.php');
        $rules = new DomainDeclarationValidator(starterKitFiles: [$listed]);
        $paths = [$listed, $this->fixture('Good'), $this->fixture('Wrong')];

        $violations = $this->violationsOf($rules, $paths, ViolationType::StarterKitUsesDomain);

        $haystack = $this->reasons($violations);
        $this->assertContains(
            self::STARTER_KIT_REASON,
            $haystack,
        );
    }

    public function test_a_file_declaring_another_domain_namespace_fails(): void
    {
        $rules = new DomainDeclarationValidator();
        $paths = [$this->fixture('Good'), $this->fixture('Wrong')];

        $violations = $this->violationsOf($rules, $paths, ViolationType::NamespaceOutsideDomain);

        $actual = array_map(fn (Violation $violation) => [$violation->subject, $violation->owner], $violations);
        $this->assertSame(
            [['Tests\Fixtures\Declarations\Good', 'Tests\Fixtures\Declarations\Wrong']],
            $actual,
        );
    }

    /**
     * What the validator finds in the files under the paths, only of one kind when a kind is named.
     *
     * @param  list<string>  $paths
     * @return list<Violation>
     */
    private function violationsOf(
        DomainDeclarationValidator $rules,
        array $paths,
        ViolationType|null $type = null,
    ): array {
        $violations = $rules->validate(ArchitectureTester::findingsByFile($rules, $paths));

        if ($type === null) {
            return $violations;
        }

        return array_values(array_filter($violations, fn (Violation $violation) => $violation->type === $type));
    }

    /**
     * @param  list<Violation>  $violations
     * @return list<string>
     */
    private function reasons(array $violations): array
    {
        return array_map(fn (Violation $violation) => $violation->reason(), $violations);
    }

    private function registry(): DomainRegistry
    {
        return DomainRegistry::from([GoodDomain::class, WrongDomain::class]);
    }

    /**
     * The folders are taken from the loaded classes, so the paths match whichever checkout the autoloader reads.
     */
    private function fixture(string $path): string
    {
        return dirname($this->registry()->get('Good')->folder).'/'.$path;
    }
}
