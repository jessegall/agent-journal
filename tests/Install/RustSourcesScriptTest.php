<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Covers which files the digest of a program goes by.
 */
#[TestSubject('rust/sources.sh')]
final class RustSourcesScriptTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-rust-sources-'.getmypid();

        $this->write('rust/Cargo.toml', "[workspace]\n");
        $this->write('rust/Cargo.lock', "version = 4\n");
        $this->write('rust/sources.sh', File::get(base_path('rust/sources.sh')));
        $this->write('rust/sources.rs', "// flag\n");
        $this->write('rust/sources_build.rs', "// build\n");
        $this->write('rust/hooks/Cargo.toml', implode("\n", [
            '[dependencies]',
            'wire = { path = "../wire" }',
            '[dev-dependencies]',
            'trial = { path = "../trial" }',
            '',
        ]));
        $this->write('rust/hooks/src/main.rs', 'const TOOLS: &str = include_str!("../../../resources/tools.json");'."\n");
        $this->write('rust/wire/Cargo.toml', "[package]\n");
        $this->write('rust/wire/src/lib.rs', "// wire\n");
        $this->write('rust/trial/Cargo.toml', "[package]\n");
        $this->write('resources/tools.json', "[]\n");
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

    #[TestWith(['rust/hooks/src/main.rs'], 'the program')]
    #[TestWith(['rust/wire/src/lib.rs'], 'a crate it uses')]
    #[TestWith(['rust/Cargo.lock'], 'the versions of its libraries')]
    #[TestWith(['resources/tools.json'], 'a file it takes in')]
    public function test_a_change_of_what_a_program_is_built_from_changes_its_digest(string $file): void
    {
        $before = $this->digest();

        File::append("{$this->folder}/{$file}", "changed\n");

        $this->assertNotSame($before, $this->digest());
    }

    #[TestWith(['rust/trial/src/lib.rs'], 'a crate only its tests take')]
    #[TestWith(['rust/wire/tests/answers.rs'], 'a test')]
    #[TestWith(['rust/other/src/lib.rs'], 'another crate')]
    public function test_a_change_the_build_never_sees_leaves_the_digest(string $file): void
    {
        $before = $this->digest();

        $this->write($file, "changed\n");

        $this->assertSame($before, $this->digest());
    }

    private function write(string $file, string $contents): void
    {
        File::ensureDirectoryExists(dirname("{$this->folder}/{$file}"));
        File::put("{$this->folder}/{$file}", $contents);
    }

    private function digest(): string
    {
        $digest = trim(Process::run(['sh', "{$this->folder}/rust/sources.sh", 'hooks'])->throw()->output());

        $this->assertMatchesRegularExpression('~^[0-9a-f]{64}$~', $digest);

        return $digest;
    }
}
