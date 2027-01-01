<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Engine\Files\Jobs\TemporaryFolderCleaner;
use App\Engine\Sessions\Dto\SourceImage;
use Domain\Toolkits\Dto\StagedFile;
use Domain\Toolkits\Exceptions\ImageContextRefused;
use Domain\Toolkits\Images\ToolkitImageBuilder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesTemporaryFolders;

#[TestSubject(ToolkitImageBuilder::class)]
final class ToolkitImageBuilderTest extends EngineTestCase
{
    use LeavesTemporaryFolders;

    /**
     * The folder this test's images are written in.
     */
    private string $imagesRoot;

    public function test_a_context_goes_a_day_after_its_last_use_and_one_that_was_staged_after_an_hour(): void
    {
        $this->assertLeftFoldersGo("{$this->imagesRoot}/contexts", 86_400, writtenFile: 'Dockerfile');
        $this->assertLeftFoldersGo("{$this->imagesRoot}/staging", 3_600);
    }

    public function test_a_context_that_is_used_again_counts_as_used_now(): void
    {
        $builder = $this->app->make(ToolkitImageBuilder::class);
        $context = $builder->installImage('journal-tool-1', 'FROM scratch', [])->contextFolder();

        touch("{$context}/Dockerfile", now()->subDays(2)->getTimestamp());

        $builder->installImage('journal-tool-1', 'FROM scratch', []);

        $this->app->call([new TemporaryFolderCleaner(), 'handle']);

        $this->assertDirectoryExists($context);
    }

    public function test_an_assembled_image_copies_only_its_sources_and_links_only_the_named_programs(): void
    {
        $image = $this->app->make(ToolkitImageBuilder::class)->assembledImage(
            'journal-final-1',
            $this->source('provider', '/'),
            [
                $this->source('search', '/opt/programs/search-tools'),
                $this->source('python', '/opt/programs/python-runtime'),
            ],
            [
                'rg' => '/opt/programs/search-tools/bin/rg',
                'python3' => '/opt/programs/python-runtime/bin/python3',
            ],
            ['bash', 'git'],
            [],
        );

        $dockerfile = File::get($image->dockerfile());

        $this->assertStringContainsString(
            "FROM ref-search AS part0\nFROM ref-python AS part1\nFROM ref-provider\n",
            $dockerfile,
        );

        $this->assertStringContainsString(
            'COPY --from=part0 /opt/programs/search-tools/ /opt/programs/search-tools/',
            $dockerfile,
        );

        $this->assertStringContainsString(' && ln -s /opt/programs/search-tools/bin/rg /opt/exports/rg', $dockerfile);
        $this->assertStringContainsString('ENV PATH=$PATH:/opt/exports', $dockerfile);
        $this->assertStringEndsWith("USER agent\nWORKDIR /home/agent\n", $dockerfile);
        $this->assertStringNotContainsString('/bin/ /', $dockerfile);
    }

    public function test_an_assembled_image_without_sources_is_the_provider_image_as_it_is(): void
    {
        $image = $this->app->make(ToolkitImageBuilder::class)->assembledImage(
            'journal-final-2',
            $this->source('provider', '/'),
            [],
            [],
            [],
            [],
        );

        $this->assertSame("FROM ref-provider\nUSER agent\nWORKDIR /home/agent\n", File::get($image->dockerfile()));
    }

    public function test_an_assembled_image_runs_each_block_of_lines_as_root_before_the_agent_user(): void
    {
        $image = $this->app->make(ToolkitImageBuilder::class)->assembledImage(
            'journal-final-4',
            $this->source('provider', '/'),
            [],
            [],
            [],
            ["RUN apt-get install -y jq\n", 'RUN apt-get install -y make'],
        );

        $expected = <<<'DOCKERFILE'
            FROM ref-provider
            USER root
            RUN apt-get install -y jq
            RUN apt-get install -y make
            USER agent
            WORKDIR /home/agent

            DOCKERFILE;

        $this->assertSame($expected, File::get($image->dockerfile()));
    }

    public function test_the_protected_paths_are_laid_over_the_built_image_in_one_layer_by_a_recipe_of_their_own(): void
    {
        $image = $this->app->make(ToolkitImageBuilder::class)->sealedImage(
            'journal-sealed-1',
            $this->source('provider', '/'),
            $this->source('built', '/'),
            ['/usr/bin/jq', '/etc/journal/'],
        );

        $expected = <<<'DOCKERFILE'
            FROM ref-provider AS journal
            USER root
            RUN mkdir /journal-sealed && cd / && cp --archive --parents usr/bin/jq etc/journal/ /journal-sealed/
            FROM ref-built
            USER root
            COPY --from=journal /journal-sealed/ /
            USER 10001:10001
            WORKDIR /home/agent

            DOCKERFILE;

        $this->assertSame($expected, File::get($image->dockerfile()));
    }

    #[DataProvider('refusedExports')]
    public function test_an_export_that_cannot_be_offered_is_refused(string $alias, string $path): void
    {
        $search = $this->source('search', '/opt/programs/search-tools');

        $this->assertThrows(
            fn () => $this->app->make(
                ToolkitImageBuilder::class,
            )->assembledImage('journal-final-3', $this->source('provider', '/'), [$search], [
                'fd' => '/opt/programs/search-tools/bin/fd',
                $alias => $path,
            ], ['git'], []),
            ImageContextRefused::class,
        );
    }

    /**
     * Exports the builder refuses: a reserved name, a base command, a sibling of another case, one outside the parts,
     * a whole bin folder and one that escapes its root.
     *
     * @return array<string, array{string, string}>
     */
    public static function refusedExports(): array
    {
        return [
            'reserved' => ['journal-hook', '/opt/programs/search-tools/bin/x'],
            'base command' => ['git', '/opt/programs/search-tools/bin/git'],
            'sibling' => ['FD', '/opt/programs/search-tools/bin/fd'],
            'outside the parts' => ['sh', '/usr/bin/sh'],
            'whole bin' => ['all', '/opt/programs/search-tools/bin'],
            'climbing out' => ['up', '/opt/programs/search-tools/../../etc/passwd'],
            'not a plain name' => ['rg;rm', '/opt/programs/search-tools/bin/rg'],
        ];
    }

    public function test_a_staged_file_keeps_its_mode_and_its_bytes(): void
    {
        $source = $this->sourceFile('rg', 'the program');

        $image = $this->app->make(
            ToolkitImageBuilder::class,
        )->installImage('journal-step-1', "FROM scratch\nCOPY rg /opt/rg\n", [
            new StagedFile($source, 'rg', '0755', hash('sha256', 'the program')),
        ]);

        $copied = "{$image->contextFolder()}/rg";

        $this->assertSame('the program', File::get($copied));
        $this->assertSame('0755', File::chmod($copied));
    }

    #[DataProvider('refusedFiles')]
    public function test_a_file_kept_out_of_a_context_is_refused_and_nothing_is_left_staged(
        string $destination,
        string $mode,
        bool $isLink,
        bool $isChanged,
    ): void {
        $source = $this->sourceFile('fd', 'bytes');

        if ($isLink) {
            $link = dirname($source).'/fd-link';

            File::delete($link);

            File::link($source, $link);

            $source = $link;
        }

        $digest = $isChanged ? hash('sha256', 'other bytes') : hash('sha256', 'bytes');

        $files = [
            new StagedFile($this->sourceFile('rg', 'rg'), 'rg', '0755', hash('sha256', 'rg')),
            new StagedFile($source, $destination, $mode, $digest),
        ];

        $this->assertThrows(
            fn () => $this->app->make(ToolkitImageBuilder::class)->installImage(
                'journal-step-2',
                'FROM scratch',
                $files,
            ),
            ImageContextRefused::class,
        );

        $this->assertSame([], File::directories("{$this->imagesRoot}/staging"));
    }

    /**
     * Files the builder refuses: a link, one that escapes its root, an absolute path, a second rg, a mode that is neither
     * readable nor runnable, and bytes that changed.
     *
     * @return array<string, array{string, string, bool, bool}>
     */
    public static function refusedFiles(): array
    {
        return [
            'link' => ['fd', '0755', true, false],
            'climbing out' => ['../fd', '0755', false, false],
            'absolute' => ['/fd', '0755', false, false],
            'duplicate' => ['rg', '0755', false, false],
            'mode' => ['fd', '0777', false, false],
            'changed bytes' => ['fd', '0755', false, true],
        ];
    }

    /**
     * A checked part, its reference named after it.
     */
    private function source(string $name, string $folder): SourceImage
    {
        return new SourceImage(hash('sha256', $name), "ref-{$name}", $folder, "sha256:{$name}");
    }

    /**
     * A file on this machine with the bytes, for a context to take.
     */
    private function sourceFile(string $name, string $bytes): string
    {
        $path = storage_path("framework/testing/image-sources/{$name}");

        File::ensureDirectoryExists(dirname($path));

        File::put($path, $bytes);

        return $path;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->imagesRoot = storage_path('framework/testing/agent-images-'.Str::ulid());

        config(['journal.docker.agent_images_root' => $this->imagesRoot]);

        File::ensureDirectoryExists("{$this->imagesRoot}/staging");

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->imagesRoot));
    }
}
