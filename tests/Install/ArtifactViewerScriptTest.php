<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('scripts/lib/artifact-viewer.sh')]
final class ArtifactViewerScriptTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-viewer-'.bin2hex(random_bytes(4));

        File::ensureDirectoryExists("{$this->folder}/rust/artifact-viewer/src");
        File::ensureDirectoryExists("{$this->folder}/.docker/hooks");

        File::put("{$this->folder}/rust/artifact-viewer/Cargo.toml", "[package]\n");
        File::put("{$this->folder}/rust/artifact-viewer/src/main.rs", "fn main() {}\n");
        File::put("{$this->folder}/rust/Cargo.lock", "version = 3\n");
        File::put("{$this->folder}/.docker/hooks/Dockerfile", "FROM scratch\n");
        File::put("{$this->folder}/.env", "APP_KEY=base64:journal\nDB_PASSWORD=database\n");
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

    public function test_the_password_is_made_once_from_nothing_the_journal_holds(): void
    {
        $this->prepare();

        $password = File::get("{$this->folder}/storage/installation/artifact-viewer-password");

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', trim($password));
        $this->assertSame(0444, fileperms("{$this->folder}/storage/installation/artifact-viewer-password") & 0777);

        $this->prepare();

        $this->assertSame($password, File::get("{$this->folder}/storage/installation/artifact-viewer-password"));
        $this->assertNotSame($password, File::get("{$this->folder}/storage/installation/guest-chat-password"));
    }

    public function test_the_release_makes_each_file_compose_mounts_from_the_installation(): void
    {
        $this->prepare();

        $compose = Yaml::parseFile(base_path('compose.yaml'), Yaml::PARSE_CUSTOM_TAGS);
        $files = $this->mountedFiles($compose);

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $this->assertFileExists("{$this->folder}/{$file}");
        }
    }

    public function test_the_viewer_is_switched_on_once_beside_the_profiles_already_there(): void
    {
        File::append("{$this->folder}/.env", "COMPOSE_PROFILES=network-door\n");

        $this->prepare();
        $this->prepare();

        $this->assertStringContainsString(
            "COMPOSE_PROFILES=network-door,artifact-sharing\n",
            File::get("{$this->folder}/.env"),
        );
    }

    public function test_the_viewer_number_changes_with_the_viewer_and_with_nothing_else(): void
    {
        $first = $this->buildNumber();

        File::put("{$this->folder}/.installed-commit", "another\n");

        $this->assertSame($first, $this->buildNumber());

        File::put("{$this->folder}/rust/artifact-viewer/src/main.rs", "fn main() { run() }\n");

        $this->assertNotSame($first, $this->buildNumber());

        $second = $this->buildNumber();
        File::ensureDirectoryExists("{$this->folder}/rust/artifact-viewer/src/guest");
        File::put("{$this->folder}/rust/artifact-viewer/src/guest/main.rs", "fn main() {}\n");

        $this->assertNotSame($second, $this->buildNumber());
    }

    #[TestWith(['', true])]
    #[TestWith(["SESSION_DOMAIN=\n", true])]
    #[TestWith(["SESSION_DOMAIN=null\n", true])]
    #[TestWith(["SESSION_DOMAIN=.example.com\n", false])]
    public function test_only_a_cookie_of_the_journals_own_address_is_accepted(string $setting, bool $accepted): void
    {
        File::append("{$this->folder}/.env", $setting);

        $this->assertSame($accepted, $this->shell('has_host_only_session')->successful());
    }

    /**
     * @return void
     */
    private function prepare(): void
    {
        $result = $this->shell('prepare_viewer');

        $this->assertTrue($result->successful(), $result->errorOutput());
    }

    /**
     * The secrets and bound paths of compose.yaml in the installation's folder, but for folders, which Compose makes.
     *
     * @param  array<string, mixed>  $compose
     * @return list<string>
     */
    private function mountedFiles(array $compose): array
    {
        $sources = array_column($compose['secrets'], 'file');

        foreach ($compose['services'] as $service) {
            $sources = [...$sources, ...array_filter($service['volumes'] ?? [], is_string(...))];
        }

        $paths = array_map($this->pathOf(...), $sources);

        return array_values(array_filter($paths, $this->isFileOfTheInstallation(...)));
    }

    /**
     * The path on the host of a mount or a secret, with a setting's default in place of the setting.
     */
    private function pathOf(string $source): string
    {
        $withDefaults = preg_replace('/\$\{[A-Z_]+:-([^}]*)\}/', '$1', $source);

        return explode(':', $withDefaults)[0];
    }

    /**
     * Whether the path lies in the installation's folder and is none of the folders mounted from it.
     */
    private function isFileOfTheInstallation(string $path): bool
    {
        $folders = ['', '/reset', '/resources', '/github-cli', '/requests', '/tunnel-switch', '/reports/network'];
        $isFolder = in_array(Str::after($path, './storage/installation'), $folders, true);

        return str_starts_with($path, './storage/installation') && ! $isFolder;
    }

    /**
     * @return string
     */
    private function buildNumber(): string
    {
        $this->prepare();

        preg_match('/^JOURNAL_ARTIFACT_VIEWER_BUILD=(.+)$/m', File::get("{$this->folder}/.env"), $matches);

        return $matches[1];
    }

    /**
     * @param  string  $call
     * @return ProcessResult
     */
    private function shell(string $call): ProcessResult
    {
        $script = 'cd "$2"; for name in settings random artifact-viewer; do . "$1/scripts/lib/$name.sh"; done; '.$call;

        return Process::run(['/bin/sh', '-c', $script, 'viewer', base_path(), $this->folder]);
    }
}
