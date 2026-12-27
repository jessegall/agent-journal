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
 * A service on the machine goes on with the new scripts as soon as an update changed any of them.
 */
#[TestSubject('scripts/lib/script-digest.sh')]
final class ScriptDigestTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-scripts-'.bin2hex(random_bytes(4));

        foreach (['scripts/machine.sh', 'scripts/lib/network-address.sh', 'installer/lib/address-checks.sh'] as $file) {
            File::ensureDirectoryExists(dirname("{$this->folder}/{$file}"));
            File::copy(base_path($file), "{$this->folder}/{$file}");
        }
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

    #[TestWith(['scripts/machine.sh'])]
    #[TestWith(['scripts/lib/network-address.sh'])]
    #[TestWith(['installer/lib/address-checks.sh'])]
    public function test_a_change_in_any_script_gives_another_digest(string $file): void
    {
        $before = $this->digest();

        $this->assertSame($before, $this->digest());

        File::append("{$this->folder}/{$file}", "# changed\n");

        $this->assertNotSame($before, $this->digest());
    }

    private function digest(): string
    {
        $library = base_path('scripts/lib/script-digest.sh');

        return Process::run(['sh', '-euc', '. "$1"; print_script_digest "$2"', 'digest', $library, "{$this->folder}/scripts"])
            ->throw()
            ->output();
    }
}
