<?php

declare(strict_types=1);

namespace Tests\Tools;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\EngineTestCase;

/**
 * A new worktree starts its type checks from what another checkout remembers, by tools/types-memory.sh.
 */
final class TypesMemoryTest extends EngineTestCase
{
    private const string MEMORY = 'storage/framework/cache/phpstan/resultCache.php';

    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/types-memory-'.Str::random(8);

        File::ensureDirectoryExists("{$this->folder}/main");
        File::put("{$this->folder}/main/phpstan.neon", 'level: 7');

        $commands = [
            'git init -q',
            'git add .',
            'git -c user.name=Test -c user.email=test@example.com commit -qm start',
            ...array_map(static fn (string $name): string => "git worktree add -q ../{$name}", ['full', 'small', 'new']),
        ];

        Process::path("{$this->folder}/main")->run(implode(' && ', $commands))->throw();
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

    public function test_a_new_worktree_gets_the_newest_full_memory(): void
    {
        $this->remember('main', str_repeat('old', 400), '-3 hours');
        $this->remember('full', str_repeat('new', 390), '-2 hours');
        $this->remember('small', 'a few files', '-1 hour');

        $this->assertSame(str_repeat('new', 390), $this->memoryAfterCopying());
    }

    public function test_a_memory_of_its_own_stays_until_the_settings_change(): void
    {
        $this->remember('main', str_repeat('new', 400), '-1 hour');
        $this->remember('new', 'its own', '-2 hours');

        touch("{$this->folder}/new/phpstan.neon", strtotime('-3 hours'));

        $this->assertSame('its own', $this->memoryAfterCopying());

        touch("{$this->folder}/new/phpstan.neon");

        $this->assertSame(str_repeat('new', 400), $this->memoryAfterCopying());
    }

    /**
     * Gives a checkout a memory of the given age.
     */
    private function remember(string $checkout, string $memory, string $age): void
    {
        $file = "{$this->folder}/{$checkout}/".self::MEMORY;

        File::ensureDirectoryExists(dirname($file));
        File::put($file, $memory);

        touch($file, strtotime($age));
    }

    /**
     * What the new worktree remembers once the script ran in it.
     */
    private function memoryAfterCopying(): string
    {
        Process::path("{$this->folder}/new")->run(['sh', base_path('tools/types-memory.sh')])->throw();

        return File::get("{$this->folder}/new/".self::MEMORY);
    }
}
