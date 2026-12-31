<?php

declare(strict_types=1);

namespace Tests\Engine\Git;

use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Finder\SplFileInfo;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The Git staging script for real on a repository in a temporary folder, reached through a Git that answers the https
 * address from that folder: the files of a tagged commit, a moved tag, a link and an address that is not https.
 */
#[TestSubject('app/Engine/Git/resources/git-stage/fetch.sh')]
final class GitStageScriptTest extends EngineTestCase
{
    private const string SCRIPT = 'app/Engine/Git/resources/git-stage/fetch.sh';

    /**
     * The address the script is given, which the Git on the path answers from the repository folder.
     */
    private const string REPOSITORY = 'https://git.test/plugin.git';

    /**
     * The manifest of the repository's package.
     */
    private const string MANIFEST = '{"key":"example","version":"1.0.0","files":["skills/a.md"]}';

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/git-stage-'.Str::random(8);

        File::ensureDirectoryExists("{$this->root}/repository/skills");

        File::put("{$this->root}/repository/manifest.json", self::MANIFEST);
        File::put("{$this->root}/repository/skills/a.md", 'A skill');
        File::put("{$this->root}/repository/setup.sh", 'echo never runs');

        $this->git(['init', '-q', '-b', 'main']);
        $this->commit('one');
        $this->git(['tag', 'v1']);
        $this->answerTheAddressFromTheFolder();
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

    public function test_the_manifest_and_the_files_it_names_of_the_tagged_commit_are_printed_and_nothing_else(): void
    {
        $lines = $this->fetch('v1', $this->headCommit());

        $this->assertSame([
            "commit\t{$this->headCommit()}",
            "file\tmanifest.json\t".base64_encode(self::MANIFEST),
            "file\tskills/a.md\t".base64_encode('A skill'),
            "result\tstaged",
        ], $lines);
    }

    public function test_a_branch_without_a_commit_gives_the_commit_it_points_at(): void
    {
        $lines = $this->fetch('v1', '');

        $this->assertSame("commit\t{$this->headCommit()}", $lines[0]);
        $this->assertSame("result\tstaged", end($lines));
    }

    public function test_listing_tags_reports_the_ref_and_peeled_commit_without_staging_files(): void
    {
        $this->git(['-c', 'user.name=t', '-c', 'user.email=t@t', 'tag', '-am', 'release', 'v2.0.0']);

        $result = Process::env([
            'PATH' => "{$this->root}/shims:".getenv('PATH'),
            'REPOSITORY' => self::REPOSITORY,
            'LIST_TAGS' => 'yes',
        ])->run(['sh', base_path(self::SCRIPT)]);

        $this->assertTrue($result->successful());
        $this->assertStringContainsString($this->headCommit()."\trefs/tags/v2.0.0^{}\n", $result->output());
        $this->assertStringEndsWith("result\ttags\n", $result->output());
        $this->assertStringNotContainsString("file\t", $result->output());
    }

    public function test_the_newest_of_a_branch_is_asked_with_every_tag_and_nothing_else(): void
    {
        $tagged = $this->headCommit();

        $this->git(['checkout', '-q', '-b', 'next']);
        File::put("{$this->root}/repository/skills/a.md", 'Next');
        $this->commit('two');

        $result = Process::env([
            'PATH' => "{$this->root}/shims:".getenv('PATH'),
            'REPOSITORY' => self::REPOSITORY,
            'LIST_NEWEST' => 'yes',
            'BRANCH_REF' => 'refs/heads/next',
        ])->run(['sh', base_path(self::SCRIPT)]);

        $this->assertSame([
            "{$this->headCommit()}\trefs/heads/next",
            "{$tagged}\trefs/tags/v1",
            "result\trefs",
        ], array_values(array_filter(explode("\n", $result->output()))));
    }

    public function test_a_tag_that_moved_to_another_commit_is_refused(): void
    {
        $approved = $this->headCommit();

        File::put("{$this->root}/repository/skills/a.md", 'Changed');

        $this->commit('two');
        $this->git(['tag', '-f', 'v1']);

        $this->assertSame(["result\tmoved"], $this->fetch('v1', $approved));
    }

    public function test_a_named_file_that_is_a_link_is_refused_and_nothing_is_printed_of_it(): void
    {
        File::delete("{$this->root}/repository/skills/a.md");

        File::link('/etc/hostname', "{$this->root}/repository/skills/a.md");

        $this->commit('link');
        $this->git(['tag', '-f', 'v1']);

        $this->assertSame(["result\trefused\tnot-a-file\tskills/a.md"], $this->fetch('v1', $this->headCommit()));
    }

    public function test_a_repository_without_a_manifest_is_refused_as_missing_that_file(): void
    {
        File::delete("{$this->root}/repository/manifest.json");

        $this->commit('no manifest');
        $this->git(['tag', '-f', 'v1']);

        $this->assertSame(["result\trefused\tmissing-file\tmanifest.json"], $this->fetch('v1', $this->headCommit()));
    }

    public function test_a_tree_is_the_files_of_the_package_folders_and_the_texts_about_it(): void
    {
        $this->addFile('composer.json', '{}');
        $this->addFile('src/Domain/Label.php', '<?php');
        $this->addFile('docs/guide.md', 'Not a part');
        $this->addFile('README.md', 'About');
        $this->addFile('LICENSE', 'Free');

        $this->commit('package');

        $this->assertSame([
            "commit\t{$this->headCommit()}",
            "file\tLICENSE\t".base64_encode('Free'),
            "file\tREADME.md\t".base64_encode('About'),
            "file\tcomposer.json\t".base64_encode('{}'),
            "file\tsrc/Domain/Label.php\t".base64_encode('<?php'),
            "result\tstaged",
        ], $this->tree());
    }

    #[TestWith(['test-extension'], 'one domain')]
    #[TestWith(['test-library'], 'several domains')]
    public function test_a_tree_leaves_nothing_of_an_extension_behind_but_its_tests(string $package): void
    {
        $example = base_path("tests/Fixtures/Packages/{$package}");

        File::copyDirectory($example, "{$this->root}/repository");
        $this->addFile('domain/Shelves/tests/ShelfTest.php', '<?php');
        $this->commit('extension');

        $lines = $this->tree(files: '2000', bytes: '1000000');
        $printed = array_filter($lines, static fn (string $line): bool => str_starts_with($line, "file\t"));
        $taken = array_map(static fn (string $line): string => explode("\t", $line)[1], $printed);
        $held = array_map(static fn (SplFileInfo $file): string => $file->getRelativePathname(), File::allFiles($example));
        $wanted = array_filter($held, static fn (string $path): bool => ! str_contains("/{$path}", '/tests/'));

        $this->assertSame([], array_values(array_diff($wanted, $taken)));
        $this->assertNotContains('domain/Shelves/tests/ShelfTest.php', $taken);
    }

    public function test_a_link_in_a_folder_of_the_package_is_refused_by_name(): void
    {
        File::ensureDirectoryExists("{$this->root}/repository/src");

        File::link('/etc/hostname', "{$this->root}/repository/src/Label.php");

        $this->commit('link');

        $this->assertSame(["result\trefused\tnot-a-file\tsrc/Label.php"], $this->tree());
    }

    public function test_a_submodule_is_refused_by_name(): void
    {
        $this->git(['update-index', '--add', '--cacheinfo', "160000,{$this->headCommit()},src/vendor"]);
        $this->git(['-c', 'user.name=t', '-c', 'user.email=t@t', 'commit', '-qm', 'submodule']);

        $this->assertSame(["result\trefused\tnot-a-file\tsrc/vendor"], $this->tree());
    }

    public function test_a_file_name_that_git_quotes_is_refused(): void
    {
        $this->addFile("src/two\nlines.php", '<?php');
        $this->commit('name');

        $this->assertStringStartsWith("result\trefused\tunsafe-path\t", $this->tree()[0]);
    }

    #[TestWith(['10', '8'])]
    #[TestWith(['1', '4096'])]
    public function test_a_tree_with_too_many_files_or_bytes_is_refused(string $files, string $bytes): void
    {
        $this->addFile('src/One.php', 'twelve bytes');
        $this->addFile('src/Two.php', 'twelve bytes');

        $this->commit('two files');

        $this->assertStringStartsWith("result\trefused\ttoo-large\t", $this->tree($files, $bytes)[0]);
    }

    public function test_git_takes_http_only_when_it_is_given_settings_that_lead_it_to_the_relay(): void
    {
        $this->tree();

        $this->assertStringNotContainsString('protocol.http.allow=always', File::get("{$this->root}/calls"));

        File::delete("{$this->root}/calls");

        $this->tree(settings: [
            'GIT_CONFIG_COUNT' => '1',
            'GIT_CONFIG_KEY_0' => 'a.b',
            'GIT_CONFIG_VALUE_0' => 'c',
        ]);

        $this->assertStringContainsString('protocol.http.allow=always', File::get("{$this->root}/calls"));
    }

    public function test_an_address_that_is_not_https_is_refused_before_any_fetch(): void
    {
        $result = Process::env([
            'REPOSITORY' => "file://{$this->root}/repository",
            'COMMIT' => $this->headCommit(),
        ])
            ->run(['sh', base_path(self::SCRIPT)]);

        $this->assertSame("result\trefused\tnot-https\n", $result->output());
    }

    /**
     * The lines the script printed for the revision and commit.
     *
     * @param  string  $revision
     * @param  string  $commit
     * @return list<string>
     */
    private function fetch(string $revision, string $commit): array
    {
        $result = Process::env([
            'PATH' => "{$this->root}/shims:".getenv('PATH'),
            'REPOSITORY' => self::REPOSITORY,
            'REVISION' => $revision,
            'COMMIT' => $commit,
            'MAX_FILES' => '10',
            'MAX_FILE_BYTES' => '1024',
            'MAX_TOTAL_BYTES' => '4096',
        ])->run(['sh', base_path(self::SCRIPT)]);

        $this->assertTrue($result->successful(), $result->errorOutput());

        return array_values(array_filter(explode("\n", $result->output()), strlen(...)));
    }

    /**
     * The lines the script printed for the tree of the default branch.
     *
     * @param  string  $files
     * @param  string  $bytes
     * @param  array<string, string>  $settings
     * @return list<string>
     */
    private function tree(string $files = '10', string $bytes = '4096', array $settings = []): array
    {
        $result = Process::env([
            'PATH' => "{$this->root}/shims:".getenv('PATH'),
            'REPOSITORY' => self::REPOSITORY,
            'MODE' => 'tree',
            'MAX_FILES' => $files,
            'MAX_TOTAL_BYTES' => $bytes,
            ...$settings,
        ])->run(['sh', base_path(self::SCRIPT)]);

        $this->assertTrue($result->successful(), $result->errorOutput());

        return array_values(array_filter(explode("\n", $result->output()), strlen(...)));
    }

    /**
     * Writes a file in the repository.
     */
    private function addFile(string $path, string $contents): void
    {
        File::ensureDirectoryExists(dirname("{$this->root}/repository/{$path}"));

        File::put("{$this->root}/repository/{$path}", $contents);
    }

    /**
     * Puts a Git on the path that answers the https address from the repository folder, and nothing else.
     */
    private function answerTheAddressFromTheFolder(): void
    {
        $real = trim(Process::run(['sh', '-c', 'command -v git'])->output());
        $address = self::REPOSITORY;

        $shim = <<<SH
            #!/bin/sh
            printf '%s\\n' "\$*" >> "{$this->root}/calls"
            for argument do
                shift
                [ "\$argument" = "{$address}" ] && argument="file://{$this->root}/repository"
                set -- "\$@" "\$argument"
            done
            exec {$real} -c protocol.file.allow=always "\$@"
            SH;

        File::ensureDirectoryExists("{$this->root}/shims");
        File::put("{$this->root}/shims/git", $shim."\n");
        File::chmod("{$this->root}/shims/git", 0755);
    }

    /**
     * The commit the repository's branch points at.
     */
    private function headCommit(): string
    {
        return trim($this->git(['rev-parse', 'HEAD'])->output());
    }

    /**
     * Commits everything in the repository.
     */
    private function commit(string $message): void
    {
        $this->git(['add', '-A']);
        $this->git(['-c', 'user.name=t', '-c', 'user.email=t@t', 'commit', '-qm', $message]);
    }

    /**
     * Runs Git in the repository.
     *
     * @param  list<string>  $arguments
     * @return ProcessResult
     */
    private function git(array $arguments): ProcessResult
    {
        return Process::path("{$this->root}/repository")->run(['git', ...$arguments])->throw();
    }
}
