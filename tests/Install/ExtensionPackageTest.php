<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\AffectedTests\ExtensionPackage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionPackage::class)]
final class ExtensionPackageTest extends EngineTestCase
{
    public function test_the_changed_selection_covers_its_own_staged_and_untracked_files(): void
    {
        $folder = sys_get_temp_dir().'/extension-changes-'.Str::random(8);
        File::ensureDirectoryExists($folder.'/src');

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        $manifest = [
            'name' => 'example/notes',
            'autoload' => ['psr-4' => ['Domain\\ExampleNotes\\' => 'src/']],
        ];
        $source = $folder.'/src/';
        File::put($folder.'/composer.json', json_encode($manifest, JSON_THROW_ON_ERROR));
        File::put($source.'Revised.php', '<?php');
        File::put($source.'Unchanged.php', '<?php');

        $this->git($folder, ['init']);
        $this->git($folder, ['add', '.']);
        $this->git($folder, ['-c', 'user.name=Example', '-c', 'user.email=example@example.test', 'commit', '-m', 'Initial']);

        File::put($source.'Revised.php', "<?php\n");
        $this->git($folder, ['add', 'src/Revised.php']);
        File::put($source.'NewFile.php', '<?php');

        $extension = ExtensionPackage::named(base_path(), 'example/notes', $folder);

        $this->assertEqualsCanonicalizing([$source.'Revised.php', $source.'NewFile.php'], $extension->files(true));
    }

    public function test_a_package_of_several_domains_knows_the_sources_tests_and_type_module_of_each(): void
    {
        $folder = sys_get_temp_dir().'/extension-library-'.Str::random(8);

        foreach (['src', 'domain/Loans/src', 'domain/Shelves/src'] as $inside) {
            File::ensureDirectoryExists("{$folder}/{$inside}");
        }

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        $manifest = ['name' => 'example/library', 'autoload' => ['psr-4' => ['Extension\\Library\\' => 'src/']]];
        File::put($folder.'/composer.json', json_encode($manifest, JSON_THROW_ON_ERROR));

        $extension = ExtensionPackage::named(base_path(), 'example/library', $folder);
        $root = realpath($folder);

        $this->assertSame(['Loans', 'Shelves'], $extension->domains());
        $this->assertSame([
            'Extension\\Library\\' => "{$root}/src",
            'Extension\\Library\\Loans\\' => "{$root}/domain/Loans/src",
            'Extension\\Library\\Shelves\\' => "{$root}/domain/Shelves/src",
        ], $extension->sourceFolders());
        $this->assertSame("{$root}/domain/Loans/tests", $extension->testFolders()['Extension\\Library\\Loans\\Tests\\']);
        $this->assertSame(
            ['generated/types/libraryloans', 'generated/types/libraryshelves'],
            $extension->typeModules(),
        );
    }

    /**
     * Runs one successful command inside the test package's checkout.
     *
     * @param  string  $folder
     * @param  list<string>  $arguments
     * @return void
     */
    private function git(string $folder, array $arguments): void
    {
        $result = Process::path($folder)->run(['git', ...$arguments]);

        $this->assertTrue($result->successful(), $result->errorOutput());
    }
}
