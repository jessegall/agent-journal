<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Extensions\Reading\ExtensionReader;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('scripts/lib/extension-files.sh')]
final class ExtensionFilesScriptTest extends EngineTestCase
{
    #[TestWith(['test-extension'], 'one domain')]
    #[TestWith(['test-library'], 'several domains, with their maker in front')]
    public function test_the_domains_the_journal_reads_in_a_package_are_taken_over_with_their_files(string $package): void
    {
        $folder = base_path("tests/Fixtures/Packages/{$package}");
        $files = [];

        foreach (File::allFiles($folder) as $file) {
            $files[$file->getRelativePathname()] = $file->getContents();
        }

        $domains = new ExtensionReader()->read($files)->facts->domains;

        $this->assertNotSame([], $domains);
        $this->assertTrue($this->succeeds('are_domain_classes "$1"', implode(' ', $domains)));

        foreach ($domains as $domain) {
            $this->assertTrue($this->succeeds('has_domain_file "$1" "$2"', $folder, $domain));
        }
    }

    #[TestWith(['Domain\Labels\OtherDomain'])]
    #[TestWith(['Acme\Boxes\Labels\More\MoreDomain'])]
    #[TestWith(['Domain\Boxes\Labels\LabelsDomain'])]
    #[TestWith(['\Boxes\Labels\LabelsDomain'])]
    #[TestWith(['Boxes\..\LabelsDomain'])]
    #[TestWith(['LabelsDomain'])]
    public function test_a_name_of_another_shape_is_refused(string $domain): void
    {
        $this->assertFalse($this->succeeds('are_domain_classes "$1"', $domain));
    }

    /**
     * Whether the shell line succeeds with the functions of the script and the words as its arguments.
     */
    private function succeeds(string $line, string ...$words): bool
    {
        $script = base_path('scripts/lib/extension-files.sh');

        return Process::run(['sh', '-c', ". \"\$0\"; {$line}", $script, ...$words])->successful();
    }
}
