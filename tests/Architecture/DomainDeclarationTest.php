<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Domains\Domain;
use App\Domains\DomainRegistry;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\DeclarationRuleValidator;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Architecture\Support\Violation;
use Tests\Fixtures\Declarations\Good\GoodDomain;
use Tests\Fixtures\Declarations\Wrong\WrongDomain;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Domain classes, the files outside every domain, namespaces inside domain folders and the shared places: the domain
 * foundation and Core in app.
 * It does not see edits inside the listed starter-kit files beyond the domain names they use.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class DomainDeclarationTest extends TestCase
{
    private const string STARTER_KIT_REASON = 'is starter-kit code that uses Tests\\Fixtures\\Declarations\\Good\\GoodItem of Good; starter-kit code may use no domain';

    /**
     * The starter-kit files that exist today, relative to app; new behaviour lives in a domain.
     */
    private const array STARTER_KIT_FILES = [
        'Providers/AppServiceProvider.php',
    ];

    public function test_the_real_app_declares_everything_where_it_belongs(): void
    {
        $appFolder = $this->appFolder();
        $starterKitFiles = array_map(fn (string $file) => "{$appFolder}/{$file}", self::STARTER_KIT_FILES);
        $rules = $this->rules($this->app->make(DomainRegistry::class));
        $files = DomainFileReader::in(DomainFileReader::domainCode());

        $violations = [
            ...$rules->misnamedDomainClasses($files, 'Domain'),
            ...$rules->filesOutsideDomains($files, [], []),
            ...$rules->starterKitDomainUses($starterKitFiles),
            ...$rules->namespacesOutsideDomains(),
        ];

        $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
    }

    public function test_a_domain_class_too_deep_or_misnamed_behind_an_abstract_base_fails(): void
    {
        $files = DomainFileReader::in([$this->fixture('Good'), $this->fixture('Deep'), $this->fixture('Based')]);

        $violations = $this->rules($this->registry())->misnamedDomainClasses($files, 'Tests\Fixtures\Declarations');

        $this->assertSame([
            'Tests\\Fixtures\\Declarations\\Based\\ConcreteBased',
            'Tests\\Fixtures\\Declarations\\Deep\\Inner\\InnerDomain',
        ], array_map(fn (Violation $violation) => $violation->subject, $violations));
    }

    public function test_a_file_outside_domains_and_not_on_the_starter_kit_list_fails(): void
    {
        $listed = $this->fixture('App/Http/Listed.php');
        $files = DomainFileReader::in([$this->fixture('App')]);

        $violations = $this->rules($this->registry())->filesOutsideDomains(
            $files,
            [$this->fixture('Shared')],
            [$listed],
        );

        $this->assertSame(
            [$this->fixture('App/Http/NewController.php')],
            array_map(fn (Violation $violation) => $violation->file, $violations),
        );
    }

    public function test_starter_kit_code_can_use_no_domain(): void
    {
        $violations = $this->rules($this->registry())->starterKitDomainUses([$this->fixture('App/Http/Listed.php')]);

        $this->assertContains(
            self::STARTER_KIT_REASON,
            $this->reasons($violations),
        );
    }

    public function test_a_file_declaring_another_domain_namespace_fails(): void
    {
        $violations = $this->rules($this->registry())->namespacesOutsideDomains();

        $this->assertSame(
            [['Tests\Fixtures\Declarations\Good', 'Tests\Fixtures\Declarations\Wrong']],
            array_map(fn (Violation $violation) => [$violation->subject, $violation->owner], $violations),
        );
    }

    /**
     * @param  list<Violation>  $violations
     * @return list<string>
     */
    private function reasons(array $violations): array
    {
        return array_map(fn (Violation $violation) => $violation->reason(), $violations);
    }

    private function rules(DomainRegistry $registry): DeclarationRuleValidator
    {
        return new DeclarationRuleValidator($registry->all(), ProjectRootList::fromComposer(base_path('composer.json')));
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

    private function appFolder(): string
    {
        return app_path();
    }
}
