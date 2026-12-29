<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A journal that runs from a checkout of its own builds the page files of a commit once and then serves them.
 */
#[TestSubject('.docker/dev/page-files.sh')]
final class PageFilesScriptTest extends EngineTestCase
{
    /**
     * Stands in for npm: notes each call, and builds one page file with the text of the page in its name.
     */
    private const string NPM = <<<'SH'
        #!/bin/sh
        printf '%s\n' "$*" >> "$NPM_CALLS"
        case "$1" in
            ci) mkdir -p node_modules ;;
            run)
                [ "${BUILD_STATUS:-0}" = 0 ] || exit "$BUILD_STATUS"
                rm -rf public/build && mkdir -p public/build/assets
                name=app-$(cat resources/js/app.ts).js
                cat resources/js/app.ts > "public/build/assets/$name"
                printf '{"file": "%s"}' "$name" > public/build/manifest.json
                printf '{}' > public/build/fonts-manifest.json
                ;;
        esac
        SH;

    private string $folder;

    private string $checkout;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/page-files-'.Str::random(8);
        $this->checkout = "{$this->folder}/checkout";

        $files = [
            'package.json', 'package-lock.json', 'vite.config.ts', 'tsconfig.json', 'composer.json', 'composer.lock',
            'resources/js/app.ts', 'resources/css/app.css', 'resources/views/app.blade.php',
            'domain/Chat/resources/js/chat.ts', 'app/Server.php',
        ];

        foreach ($files as $file) {
            $this->write($file, 'one');
        }

        $this->write('.gitignore', "vendor\npublic/build\n");
        $this->write('vendor/laravel/framework/src/Illuminate/Pagination/resources/views/list.blade.php', 'pages');
        $this->write('vendor/acme/colours/resources/css/journal.css', 'colours');
        $this->write('vendor/acme/library/domain/Loans/resources/js/pages/Loans.vue', 'loans');

        File::ensureDirectoryExists("{$this->folder}/bin");
        File::put("{$this->folder}/bin/npm", self::NPM);
        File::chmod("{$this->folder}/bin/npm", 0755);

        $this->git('init', '--quiet');
        $this->commit();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_it_builds_the_page_files_of_a_commit_the_checkout_is_not_on_and_serves_them_after(): void
    {
        $this->commitPage('two');
        $this->git('checkout', '--quiet', 'HEAD~1');

        $this->runScript('build', 'newest')->throw();

        $this->assertFileExists("{$this->checkout}/public/build/assets/app-two.js");
        $this->assertFileDoesNotExist("{$this->checkout}/public/build/manifest.json");
        $this->assertFileExists("{$this->folder}/page-files/source/vendor/acme/colours/resources/css/journal.css");
        $this->assertFileExists(
            "{$this->folder}/page-files/source/vendor/acme/library/domain/Loans/resources/js/pages/Loans.vue",
        );

        $this->runScript('serve')->throw();

        $this->assertStringContainsString('app-two.js', $this->servedList());
        $this->assertFileExists("{$this->checkout}/public/build/fonts-manifest.json");
    }

    public function test_it_builds_only_when_what_the_pages_are_built_from_changed(): void
    {
        $this->runScript('build', 'HEAD')->throw();

        $this->write('app/Server.php', 'two');
        $this->write('resources/js/app.test.ts', 'two');
        $this->commit();
        $this->runScript('build', 'HEAD')->throw();

        $this->assertSame(['ci --no-audit --no-fund', 'run build:frontend'], $this->npmCalls());

        $this->commitPage('two');
        $this->runScript('build', 'HEAD')->throw();

        $this->assertSame(
            ['ci --no-audit --no-fund', 'run build:frontend', 'run build:frontend'],
            $this->npmCalls(),
        );
    }

    public function test_an_open_page_finds_its_old_files_for_two_days_after_they_were_replaced(): void
    {
        $this->buildAndServe();

        $old = "{$this->checkout}/public/build/assets/app-one.js";

        touch($old, strtotime('-5 days'));

        $this->commitPage('two');
        $this->buildAndServe();

        $this->assertFileExists($old);

        touch($old, strtotime('-5 days'));

        $this->commitPage('three');
        $this->buildAndServe();

        $this->assertFileDoesNotExist($old);
        $this->assertFileExists("{$this->checkout}/public/build/assets/app-two.js");
        $this->assertStringContainsString('app-three.js', $this->servedList());
    }

    public function test_an_existing_served_build_gets_its_own_list_of_files_to_keep(): void
    {
        $this->buildAndServe();

        $list = "{$this->checkout}/bootstrap/cache/served-page-files";
        $old = "{$this->checkout}/public/build/assets/app-one.js";
        File::delete($list);

        $this->buildAndServe();

        $this->assertStringContainsString('app-one.js', File::get($list));

        touch($old, strtotime('-5 days'));
        $this->commitPage('two');
        $this->buildAndServe();

        $this->assertFileExists($old);
    }

    public function test_a_build_that_fails_is_never_served(): void
    {
        $this->buildAndServe();
        $this->commitPage('two');

        $this->assertFalse($this->runScript('build', 'HEAD', ['BUILD_STATUS' => '1'])->successful());
        $this->assertFalse($this->runScript('serve')->successful());
        $this->assertStringContainsString('app-one.js', $this->servedList());
    }

    public function test_it_builds_from_the_same_sources_as_the_image_of_a_server(): void
    {
        $dockerfile = File::get(base_path('.docker/app/Dockerfile'));

        preg_match('/AS frontend-sources\s+COPY --parents (.+?) \/frontend\//s', $dockerfile, $copied);

        $script = File::get(base_path('.docker/dev/page-files.sh'));
        $sources = preg_split('/[\s\\\\]+/', $copied[1] ?? '') ?: [];

        $this->assertContains('resources/js', $sources);

        // Git matches the folders of domain/Core with the pattern of the other domains.
        foreach (array_diff($sources, ['domain/Core/*/resources/js']) as $source) {
            $this->assertStringContainsString($source, $script);
        }
    }

    /**
     * Builds the page files of the commit the checkout is on and serves them.
     */
    private function buildAndServe(): void
    {
        $this->runScript('build', 'HEAD')->throw();
        $this->runScript('serve')->throw();
    }

    /**
     * Runs the script in the checkout, with npm standing in; a commit goes to its build.
     *
     * @param  array<string, string>  $environment
     */
    private function runScript(string $action, string $commit = '', array $environment = []): ProcessResult
    {
        return Process::path($this->checkout)
            ->env([
                'PATH' => "{$this->folder}/bin:".getenv('PATH'),
                'NPM_CALLS' => "{$this->folder}/npm-calls",
                'PAGE_FILES_FOLDER' => "{$this->folder}/page-files",
                ...$environment,
            ])
            ->timeout(20)
            ->run(['sh', base_path('.docker/dev/page-files.sh'), $action, $commit]);
    }

    /**
     * Commits another text of the page.
     */
    private function commitPage(string $text): void
    {
        $this->write('resources/js/app.ts', $text);
        $this->commit();
    }

    /**
     * Commits the checkout as it stands.
     */
    private function commit(): void
    {
        $this->git('add', '--all');
        $this->git('-c', 'user.name=Test', '-c', 'user.email=test@example.com', 'commit', '--quiet', '-m', 'change');
        $this->git('branch', '--force', 'newest');
    }

    /**
     * Runs Git in the checkout.
     */
    private function git(string ...$arguments): void
    {
        Process::path($this->checkout)->run(['git', ...$arguments])->throw();
    }

    /**
     * Writes a file of the checkout.
     */
    private function write(string $file, string $text): void
    {
        File::ensureDirectoryExists(dirname("{$this->checkout}/{$file}"));
        File::put("{$this->checkout}/{$file}", $text);
    }

    /**
     * The list of the files the journal serves.
     */
    private function servedList(): string
    {
        return File::get("{$this->checkout}/public/build/manifest.json");
    }

    /**
     * Each call of npm, in order.
     *
     * @return list<string>
     */
    private function npmCalls(): array
    {
        return explode("\n", trim(File::get("{$this->folder}/npm-calls")));
    }
}
