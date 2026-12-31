<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Extensions\Fit\FitFile;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('.docker/app/check-extension-pages.sh')]
final class CheckExtensionPagesScriptTest extends EngineTestCase
{
    private const string ROOT_PAGE = 'vendor/acme/box-labels/resources/js/pages/labels/Labels.vue';

    private const string DOMAIN_PAGE = 'vendor/acme/box-labels/domain/Shelves/resources/js/pages/shelves/Shelves.vue';

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/extension-pages-'.Str::random(8);

        foreach ([self::ROOT_PAGE, self::DOMAIN_PAGE] as $page) {
            File::ensureDirectoryExists(dirname("{$this->root}/{$page}"));
            File::put("{$this->root}/{$page}", '<template><p>Labels</p></template>');
        }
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

    public function test_a_build_with_every_page_of_the_extension_goes_on(): void
    {
        $this->keepTrial();

        $this->assertTrue($this->check([self::ROOT_PAGE, self::DOMAIN_PAGE])->successful());
    }

    public function test_a_page_the_build_misses_stops_it_and_is_named(): void
    {
        $this->keepTrial();

        $result = $this->check([self::ROOT_PAGE]);

        $this->assertFalse($result->successful());
        $this->assertStringContainsString(self::DOMAIN_PAGE, $result->errorOutput());
        $this->assertStringNotContainsString(self::ROOT_PAGE, $result->errorOutput());
    }

    public function test_an_extension_that_does_not_fit_needs_no_page(): void
    {
        $this->keepTrial(new Some('App\\Gone::method'));

        $this->assertTrue($this->check([])->successful());
    }

    /**
     * Keeps the trial of the extension as the journal itself writes it.
     *
     * @param  Option<string>  $fault
     * @return void
     */
    private function keepTrial(Option $fault = new None()): void
    {
        $project = base_path();
        $this->app->setBasePath($this->root);

        new FitFile(new Filesystem())->keep('acme/box-labels', 'one', fault: $fault);

        $this->app->setBasePath($project);
    }

    /**
     * Runs the script beside page files that hold these pages.
     *
     * @param  list<string>  $built
     * @return ProcessResult
     */
    private function check(array $built): ProcessResult
    {
        $manifest = array_fill_keys(['resources/js/app.ts', ...$built], ['file' => 'assets/page.js']);

        File::ensureDirectoryExists("{$this->root}/public/build");
        File::put("{$this->root}/public/build/manifest.json", json_encode($manifest, JSON_THROW_ON_ERROR));

        return Process::path($this->root)->run(['sh', base_path('.docker/app/check-extension-pages.sh')]);
    }
}
