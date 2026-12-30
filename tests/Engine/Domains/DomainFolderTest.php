<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\DomainFolder;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DomainFolder::class)]
final class DomainFolderTest extends EngineTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        require_once base_path('tests/Fixtures/ExtensionRoots/BoxLabelsExtension.php');
    }

    #[TestWith(['Domain\\Core\\Agents\\AgentsDomain', 'Core/Agents', 'Agents'])]
    #[TestWith(['Domain\\BoxLabels\\BoxLabelsDomain', 'BoxLabels', 'BoxLabels'])]
    #[TestWith(['BoxLabels\\Printing\\Models\\Label', 'BoxLabels/Printing', 'BoxLabelsPrinting'])]
    #[TestWith(['Acme\\TestLibrary\\Shelves\\ShelvesDomain', 'TestLibrary/Shelves', 'TestLibraryShelves'])]
    #[TestWith(['Acme\\TestLibrary\\Shelves\\Models\\Shelf', 'TestLibrary/Shelves', 'TestLibraryShelves'])]
    public function test_the_folder_and_the_name_are_read_from_the_class_name(
        string $class,
        string $folder,
        string $name,
    ): void {
        $this->assertSame($folder, DomainFolder::of($class));
        $this->assertSame($name, DomainFolder::nameOf($class));
        $this->assertSame($folder, DomainFolder::find($class)->getOrElse(''));
    }

    #[TestWith(['Domain\\BoxLabels\\BoxLabelsDomain', 'BoxLabels'])]
    #[TestWith(['BoxLabels\\Printing\\PrintingDomain', 'BoxLabels'])]
    #[TestWith(['Acme\\TestLibrary\\Shelves\\ShelvesDomain', 'TestLibrary'])]
    public function test_the_name_of_an_extension_is_that_of_its_one_domain_or_of_all_together(
        string $class,
        string $name,
    ): void {
        $this->assertSame($name, DomainFolder::extensionNameOf($class));
    }

    #[TestWith(['Illuminate\\Support\\Str'])]
    #[TestWith(['BoxLabels\\BoxLabelsExtension'])]
    #[TestWith(['App\\Engine\\Domains\\DomainFolder'])]
    #[TestWith(['Acme\\TestLibrary\\TestLibraryExtension'])]
    public function test_a_class_of_no_domain_has_no_folder(string $class): void
    {
        $this->assertTrue(DomainFolder::find($class)->isEmpty());
    }
}
