<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('scripts/lib/extension-copy.sh')]
final class ExtensionCopyScriptTest extends EngineTestCase
{
    #[TestWith(['test-extension'], 'one domain')]
    #[TestWith(['test-library'], 'several domains, each with migrations of its own')]
    public function test_every_migration_of_a_package_counts_as_one_of_its_files(string $package): void
    {
        $folder = base_path("tests/Fixtures/Packages/{$package}");
        $names = [];

        foreach (File::allFiles($folder) as $file) {
            if (str_ends_with($file->getPath(), 'database/migrations')) {
                $names[] = $file->getBasename('.php');
            }
        }

        $this->assertNotSame([], $names);

        foreach ($names as $name) {
            $this->assertTrue($this->hasMigration($folder, $name), $name);
        }
    }

    public function test_a_migration_that_is_no_file_of_the_package_is_refused(): void
    {
        $folder = base_path('tests/Fixtures/Packages/test-library');

        $this->assertFalse($this->hasMigration($folder, '2027_01_01_000000_create_users_table'));
    }

    /**
     * Whether the script finds the migration among the files of the package.
     */
    private function hasMigration(string $folder, string $name): bool
    {
        $script = base_path('scripts/lib/extension-copy.sh');
        $line = '. "$0"; has_migration_file "$1" "$2"';

        return Process::run(['sh', '-c', $line, $script, $folder, $name])->successful();
    }
}
