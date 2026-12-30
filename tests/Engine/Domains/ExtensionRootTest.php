<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\ExtensionRoot;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionRoot::class)]
final class ExtensionRootTest extends EngineTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        require_once base_path('tests/Fixtures/ExtensionRoots/BoxLabelsExtension.php');
    }

    #[TestWith(['BoxLabels', 'BoxLabels\\', 'BoxLabels'])]
    #[TestWith(['BoxLabels\\Printing\\PrintingDomain', 'BoxLabels\\', 'BoxLabels'])]
    #[TestWith(['Acme\\TestLibrary\\TestLibraryExtension', 'Acme\\TestLibrary\\', 'TestLibrary'])]
    #[TestWith(['Acme\\TestLibrary\\Shelves\\Models\\Shelf', 'Acme\\TestLibrary\\', 'TestLibrary'])]
    public function test_the_root_of_one_part_or_two_is_found_by_its_extension_class(
        string $class,
        string $namespace,
        string $name,
    ): void {
        $root = ExtensionRoot::find($class)->get();

        $this->assertSame($namespace, $root->namespace);
        $this->assertSame($name, $root->name);
    }

    #[TestWith(['Acme\\Crates\\CratesDomain'])]
    #[TestWith(['Domain\\BoxLabels\\BoxLabelsDomain'])]
    #[TestWith(['App\\Engine\\Domains\\DomainFolder'])]
    public function test_a_class_of_no_extension_of_several_domains_has_no_root(string $class): void
    {
        $this->assertTrue(ExtensionRoot::find($class)->isEmpty());
    }

    #[TestWith(['BoxLabels\\Printing\\PrintingDomain', 'BoxLabels\\', 'Printing'])]
    #[TestWith(['Acme\\TestLibrary\\Shelves\\ShelvesDomain', 'Acme\\TestLibrary\\', 'Shelves'])]
    public function test_a_listed_domain_class_gives_its_root_without_being_loaded(
        string $class,
        string $namespace,
        string $domain,
    ): void {
        $root = ExtensionRoot::ofDomainClass($class);

        $this->assertSame($namespace, $root->namespace);
        $this->assertSame($domain, $root->domainOf($class));
        $this->assertSame($class, $root->domainClass($domain));
    }

    #[TestWith([['Domain\\BoxLabels\\'], 'BoxLabels\\'])]
    #[TestWith([['BoxLabels\\', 'BoxLabels\\Printing\\'], 'BoxLabels\\'])]
    #[TestWith([['Acme\\BoxLabels\\', 'BoxLabels\\Printing\\'], 'Acme\\BoxLabels\\'])]
    public function test_the_root_is_the_declared_namespace_that_ends_in_the_name(array $declared, string $root): void
    {
        $this->assertSame($root, ExtensionRoot::declaredFor('BoxLabels', $declared)->namespace);
    }
}
