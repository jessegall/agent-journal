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
 * A commit never changes a migration the list of shipped migrations names, as a server never runs one twice.
 */
#[TestSubject('.githooks/pre-commit')]
final class CommitHookTest extends EngineTestCase
{
    private const string LISTED = 'app/migrations/2026_01_01_000000_create_lamps.php';

    private const string UNLISTED = 'app/migrations/2026_01_02_000000_create_chairs.php';

    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/commit-hook-'.Str::random(8);

        $digest = sha1('<?php // lamps');

        File::ensureDirectoryExists("{$this->folder}/app/migrations");
        File::ensureDirectoryExists("{$this->folder}/tests/Architecture");
        File::ensureDirectoryExists("{$this->folder}/.git/hooks");
        File::put("{$this->folder}/CLAUDE.md", "@AGENTS.md\n");
        File::put("{$this->folder}/".self::LISTED, '<?php // lamps');
        File::put("{$this->folder}/".self::UNLISTED, '<?php // chairs');

        File::put(
            "{$this->folder}/tests/Architecture/shipped-migrations.txt",
            "{$digest} 2026_01_01_000000_create_lamps.php\n",
        );

        $this->git('init', '--quiet')->throw();

        File::copy(base_path('.githooks/pre-commit'), "{$this->folder}/.git/hooks/pre-commit");
        File::chmod("{$this->folder}/.git/hooks/pre-commit", 0755);

        $this->commit()->throw();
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

    public function test_a_listed_migration_that_changed_is_refused_until_it_is_as_it_was(): void
    {
        File::put("{$this->folder}/".self::LISTED, '<?php // lamps, in other words');

        $refused = $this->commit();

        $this->assertFalse($refused->successful());
        $this->assertStringContainsString(self::LISTED, $refused->errorOutput());

        File::put("{$this->folder}/".self::LISTED, '<?php // lamps');
        File::put("{$this->folder}/".self::UNLISTED, '<?php // chairs, in other words');

        $this->assertTrue($this->commit()->successful());
    }

    public function test_a_listed_migration_may_move_but_not_go(): void
    {
        File::ensureDirectoryExists("{$this->folder}/domain/migrations");
        File::move("{$this->folder}/".self::LISTED, "{$this->folder}/domain/migrations/".basename(self::LISTED));

        $this->assertTrue($this->commit()->successful());

        File::delete("{$this->folder}/domain/migrations/".basename(self::LISTED));

        $this->assertFalse($this->commit()->successful());
    }

    /**
     * Commits everything in the folder through the hook.
     */
    private function commit(): ProcessResult
    {
        $this->git('add', '--all')->throw();

        return $this->git(
            '-c',
            'user.name=Test',
            '-c',
            'user.email=test@example.com',
            'commit',
            '--quiet',
            '-m',
            'work',
        );
    }

    /**
     * Runs git in the folder.
     */
    private function git(string ...$arguments): ProcessResult
    {
        return Process::path($this->folder)->run(['git', ...$arguments]);
    }
}
