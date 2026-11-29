<?php

declare(strict_types=1);

namespace Tests\Unit\Connections;

use App\Connections\Exceptions\IntegrationRefused;
use App\Connections\Exceptions\ModuleInstallRefused;
use App\Connections\Integrations\ModuleInstaller;
use App\Connections\Integrations\ModuleLoader;
use App\Connections\Integrations\ModuleSnapshot;
use App\Files\Contracts\Files;
use App\Files\Enums\Permissions;
use App\Files\Enums\Place;
use App\Values\FilePath;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

/**
 * Modules are installed as immutable snapshots and made active in one step (doc 169 revision 5, section 5 and story
 * book 23): the same contents install once, an update keeps the release it replaced, code of a module's own needs both
 * digests approved, and a refused or failed install leaves the active modules as they were.
 */
final class ModuleInstallerTest extends TestCase
{
    private string $root;

    private Files $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/integration-installs-'.bin2hex(random_bytes(6));
        mkdir("{$this->root}/integrations", 0o700, true);
        mkdir("{$this->root}/sources", 0o700, true);
        config([
            'journal.files.places.integrations' => "{$this->root}/integrations",
            'journal.files.places.temporary' => "{$this->root}/sources",
        ]);
        $this->files = $this->app->make(Files::class);
    }

    protected function tearDown(): void
    {
        new Filesystem()->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_data_only_module_installs_once_and_the_same_contents_reuse_its_receipt(): void
    {
        $source = $this->source('acme', $this->manifest('acme'));

        $first = $this->installer()->install($source);
        $again = $this->installer()->install($source);

        $this->assertEquals($first, $again);
        $this->assertSame(['acme'], array_keys($this->installer()->index()));
        $this->assertSame(['acme'], array_map(fn ($definition) => $definition->key, $this->installer()->definitions()));
        $this->assertTrue($this->files->exists(FilePath::in(Place::Integrations, "{$first->release}/".ModuleLoader::MANIFEST)));
    }

    public function test_an_update_publishes_a_new_release_and_keeps_the_one_it_replaced(): void
    {
        $first = $this->installer()->install($this->source('acme', $this->manifest('acme')));
        $updated = $this->installer()->update($this->source('acme', $this->manifest('acme', ['label' => 'Acme 2'])));

        $this->assertNotSame($first->release, $updated->release);
        $this->assertSame($first->release, $updated->replacedRelease);
        $this->assertSame($updated->release, $this->installer()->index()['acme']->release);
        $this->assertTrue($this->files->isFolder(FilePath::in(Place::Integrations, $first->release)));
    }

    public function test_a_refused_update_leaves_the_active_release(): void
    {
        $first = $this->installer()->install($this->source('acme', $this->manifest('acme')));

        $this->assertThrows(
            fn () => $this->installer()->update($this->source('acme', $this->manifest('acme', ['schemaVersion' => 2]))),
            IntegrationRefused::class,
        );
        $this->assertSame($first->release, $this->installer()->index()['acme']->release);
    }

    public function test_a_module_with_code_of_its_own_installs_only_with_both_digests_approved(): void
    {
        $source = $this->source('acme', $this->manifest('acme', [
            'handlers' => [['key' => 'issue.summary', 'class' => 'JournalIntegrations\\Acme\\IssueSummary']],
        ]), ['src/IssueSummary.php' => "<?php\n\nnamespace JournalIntegrations\\Acme;\n"]);
        $digests = ModuleSnapshot::of($this->files, $source)->digests;

        $this->assertThrows(fn () => $this->installer()->install($source), ModuleInstallRefused::class);
        $this->assertSame([], $this->installer()->index());

        $this->assertEquals($digests, $this->installer()->install($source, null, $digests)->digests);
    }

    public function test_a_separately_hosted_wrapper_brings_only_its_code_and_a_new_wrapper_commit_needs_approval_again(): void
    {
        $manifest = $this->manifest('acme', [
            'source' => ['type' => 'github', 'repository' => 'https://github.com/acme/journal-wrapper', 'ref' => 'v1', 'path' => 'module'],
            'handlers' => [['key' => 'issue.summary', 'class' => 'JournalIntegrations\\Acme\\IssueSummary']],
        ]);
        $definition = ModuleSnapshot::of($this->files, $this->source('acme', $manifest));
        $first = $this->source('wrapper', '{}', ['module/src/IssueSummary.php' => "<?php\n\n// one\n", 'module/README.md' => 'Docs']);
        $second = $this->source('wrapper', '{}', ['module/src/IssueSummary.php' => "<?php\n\n// two\n"]);

        $withFirst = $definition->withWrapper($this->files, $first->child('module'));
        $withSecond = $definition->withWrapper($this->files, $second->child('module'));

        $this->assertSame($definition->digests->manifest, $withFirst->digests->manifest);
        $this->assertArrayHasKey('src/IssueSummary.php', $withFirst->files);
        $this->assertArrayNotHasKey('README.md', $withFirst->files);
        $this->assertNotSame($withFirst->digests->code, $withSecond->digests->code);

        $own = ModuleSnapshot::of($this->files, $this->source('acme', $manifest, ['src/Own.php' => "<?php\n"]));

        $this->assertThrows(fn () => $own->withWrapper($this->files, $first->child('module')), IntegrationRefused::class);
    }

    public function test_a_module_never_takes_the_key_of_a_shipped_one(): void
    {
        $this->assertThrows(
            fn () => $this->installer()->install($this->source('gitlab', $this->manifest('gitlab'))),
            ModuleInstallRefused::class,
        );
    }

    public function test_a_runnable_file_outside_its_code_or_a_submodule_refuses_the_snapshot(): void
    {
        $runnable = $this->source('acme', $this->manifest('acme'), ['install.sh' => "#!/bin/sh\n"]);
        $submodule = $this->source('acme', $this->manifest('acme'), ['.gitmodules' => "[submodule \"x\"]\n"]);

        $this->assertThrows(fn () => $this->installer()->install($runnable), IntegrationRefused::class);
        $this->assertThrows(fn () => $this->installer()->install($submodule), IntegrationRefused::class);
        $this->assertSame([], $this->installer()->index());
    }

    public function test_removing_a_module_stops_its_use_and_keeps_its_release_for_cleanup(): void
    {
        $receipt = $this->installer()->install($this->source('acme', $this->manifest('acme')));

        $this->installer()->remove('acme');

        $this->assertSame([], $this->installer()->index());
        $this->assertTrue($this->files->isFolder(FilePath::in(Place::Integrations, $receipt->release)));
    }

    private function installer(): ModuleInstaller
    {
        return $this->app->make(ModuleInstaller::class);
    }

    /**
     * A module folder holding the manifest and the other files given, by their paths in the module.
     *
     * @param  array<string, string>  $others
     */
    private function source(string $key, string $manifest, array $others = []): FilePath
    {
        $folder = FilePath::in(Place::Temporary, $key.'-'.bin2hex(random_bytes(4)));
        $this->files->makeFolder($folder, Permissions::Shared);

        foreach ([ModuleLoader::MANIFEST => $manifest, ...$others] as $path => $bytes) {
            $this->files->makeFolder($folder->child($path)->parent(), Permissions::Shared);
            $this->files->write($folder->child($path), $bytes);
        }

        return $folder;
    }

    /**
     * The shipped GitLab manifest under the given key, with the given members merged in over it.
     *
     * @param  array<string, mixed>  $changes
     */
    private function manifest(string $key, array $changes = []): string
    {
        $gitlab = $this->files->readJson(FilePath::in(Place::Project, ModuleLoader::SHIPPED_ROOT.'/gitlab/'.ModuleLoader::MANIFEST));

        return json_encode(array_replace_recursive([...$gitlab, 'key' => $key], $changes), JSON_THROW_ON_ERROR);
    }
}
