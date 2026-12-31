<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Extensions\Fit\FitFile;
use App\Engine\Options\Some;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('.docker/app/write-extension-types.sh')]
final class WriteExtensionTypesScriptTest extends EngineTestCase
{
    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/extension-types-'.Str::random(8);

        File::ensureDirectoryExists("{$this->root}/extensions");
        File::ensureDirectoryExists("{$this->root}/shims");

        File::put("{$this->root}/shims/php", "#!/bin/sh\nprintf '%s %s\\n' \"\$JOURNAL_WITHOUT_DATABASE\" \"\$*\" >> {$this->root}/calls\n");
        File::chmod("{$this->root}/shims/php", 0755);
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

    public function test_with_an_extension_the_routes_and_types_are_written_again_without_a_database(): void
    {
        File::put("{$this->root}/extensions/installed.json", '{"extensions":[{"package":"acme/labels"}]}');

        $this->write();

        $calls = File::get("{$this->root}/calls");

        $this->assertStringContainsString('yes artisan wayfinder:generate', $calls);
        $this->assertStringContainsString('typescript:transform', $calls);
    }

    #[TestWith([''])]
    #[TestWith(['{"extensions":[]}'])]
    #[TestWith(['{"extensions":[{"package":"acme/labels","leftOut":"Too old"}]}'])]
    public function test_without_an_extension_the_committed_files_stay(string $list): void
    {
        if ($list !== '') {
            File::put("{$this->root}/extensions/installed.json", $list);
        }

        $this->write();

        $this->assertStringNotContainsString('wayfinder', File::get("{$this->root}/calls"));
    }

    public function test_only_the_screens_of_an_extension_that_does_not_fit_leave_the_sources(): void
    {
        File::ensureDirectoryExists("{$this->root}/vendor/acme/box-labels/resources/js");
        File::ensureDirectoryExists("{$this->root}/vendor/acme/shelves/resources/js");

        $this->keepTrials();

        $this->write();

        $this->assertDirectoryDoesNotExist("{$this->root}/vendor/acme/box-labels/resources");
        $this->assertDirectoryExists("{$this->root}/vendor/acme/shelves/resources");
    }

    /**
     * Keeps the trial of one extension that does not fit and one that does, as the journal itself writes them.
     */
    private function keepTrials(): void
    {
        $project = base_path();
        $this->app->setBasePath($this->root);

        $trials = new FitFile(new Filesystem());

        $trials->keep('acme/box-labels', 'one', fault: new Some('App\\Gone::method'));
        $trials->keep('acme/shelves', 'one');

        $this->app->setBasePath($project);
    }

    /**
     * @return void
     */
    private function write(): void
    {
        $result = Process::path($this->root)
            ->env(['PATH' => "{$this->root}/shims:".getenv('PATH')])
            ->run(['sh', base_path('.docker/app/write-extension-types.sh')]);

        $this->assertTrue($result->successful(), $result->errorOutput());
    }
}
