<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('.docker/app/place-extensions.sh')]
final class PlaceExtensionsScriptTest extends EngineTestCase
{
    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/place-extensions-'.Str::random(8);

        File::ensureDirectoryExists("{$this->root}/extensions/acme/labels/src");
        File::ensureDirectoryExists("{$this->root}/vendor/acme/taken");
        File::put("{$this->root}/extensions/acme/labels/src/LabelsDomain.php", '<?php');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_an_extension_stands_among_the_packages_and_one_left_out_does_not(): void
    {
        $this->listed('{"package":"acme/labels"},{"package":"acme/other","leftOut":"Too old"}');

        $this->assertTrue($this->place()->successful());
        $this->assertFileExists("{$this->root}/vendor/acme/labels/src/LabelsDomain.php");
        $this->assertDirectoryDoesNotExist("{$this->root}/vendor/acme/other");
    }

    public function test_without_a_list_nothing_is_placed(): void
    {
        $this->assertTrue($this->place()->successful());
        $this->assertDirectoryDoesNotExist("{$this->root}/vendor/acme/labels");
    }

    #[TestWith(['../labels'])]
    #[TestWith(['acme/../../labels'])]
    #[TestWith(['acme'])]
    #[TestWith(['acme/taken'])]
    #[TestWith(['acme/missing'])]
    public function test_a_name_that_leads_elsewhere_or_has_no_files_stops_the_build(string $package): void
    {
        $this->listed("{\"package\":\"{$package}\"}");

        $this->assertFalse($this->place()->successful());
    }

    /**
     * Writes the list with the entries.
     */
    private function listed(string $entries): void
    {
        File::put("{$this->root}/extensions/installed.json", "{\"extensions\":[{$entries}]}");
    }

    private function place(): ProcessResult
    {
        $script = base_path('.docker/app/place-extensions.sh');

        return Process::path($this->root)->run(['sh', $script, "{$this->root}/extensions", "{$this->root}/vendor"]);
    }
}
