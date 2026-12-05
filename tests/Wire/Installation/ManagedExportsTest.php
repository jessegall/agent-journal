<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\TestCase;

/**
 * The updater's managed folder step (.docker/updater/create-managed-exports.sh) run for real: each id the journal asked
 * for gets its own folder under the installation's project-checkouts, listed once among the asked exports, and a run
 * again keeps what a clone already wrote; an id that is not plain or a checkouts folder reached through a link fails it.
 */
#[OverTheWire]
final class ManagedExportsTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = (string) tempnam(sys_get_temp_dir(), 'managed-exports');
        File::delete($this->folder);
        File::ensureDirectoryExists($this->folder);
        $this->folder = (string) realpath($this->folder);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_each_managed_id_gets_its_folder_listed_once_among_the_requested_exports(): void
    {
        File::put($this->requested(), "orchard /srv/orchard\n");

        $first = $this->create("clone-1\n# kept aside\n\nclone-2\n");
        File::put("{$this->root()}/clone-1/README.md", 'cloned');
        $again = $this->create("clone-1\nclone-2\n");

        $this->assertSame(0, $first->getExitCode(), $first->getErrorOutput());
        $this->assertSame(0, $again->getExitCode(), $again->getErrorOutput());
        $this->assertSame(
            [['orchard', '/srv/orchard'], ['clone-1', "{$this->root()}/clone-1"], ['clone-2', "{$this->root()}/clone-2"]],
            $this->requestedExports(),
        );
        $this->assertSame('cloned', File::get("{$this->root()}/clone-1/README.md"));
        $this->assertSame('0711', substr(sprintf('%o', fileperms($this->root())), -4));
    }

    public function test_no_managed_list_makes_nothing(): void
    {
        $run = $this->runStep(null);

        $this->assertSame(0, $run->getExitCode(), $run->getErrorOutput());
        $this->assertFalse(File::exists($this->root()));
    }

    public function test_an_id_that_is_not_plain_refuses_the_step_and_makes_nothing(): void
    {
        $run = $this->create("../escape\n");

        $this->assertSame(1, $run->getExitCode());
        $this->assertFalse(File::exists($this->root()));
    }

    public function test_a_checkouts_folder_reached_through_a_link_is_refused(): void
    {
        File::ensureDirectoryExists("{$this->folder}/elsewhere");
        symlink("{$this->folder}/elsewhere", $this->root());

        $run = $this->create("clone-1\n");

        $this->assertSame(1, $run->getExitCode());
        $this->assertFalse(File::exists("{$this->folder}/elsewhere/clone-1"));
    }

    private function create(string $managed): Process
    {
        File::put("{$this->folder}/managed.list", $managed);

        return $this->runStep("{$this->folder}/managed.list");
    }

    private function runStep(string|null $managed): Process
    {
        $process = new Process(['sh', base_path('.docker/updater/create-managed-exports.sh')], base_path(), [
            'PROJECT_EXPORTS_MANAGED' => $managed ?? "{$this->folder}/none.list",
            'PROJECT_EXPORTS_LIST' => $this->requested(),
            'PROJECT_CHECKOUTS_ROOT' => $this->root(),
        ]);
        $process->run();

        return $process;
    }

    /**
     * @return list<list<string>>
     */
    private function requestedExports(): array
    {
        $lines = File::lines($this->requested())->filter()->values()->all();

        return array_map(fn (string $line) => explode(' ', $line, 2), $lines);
    }

    private function requested(): string
    {
        return "{$this->folder}/asked.list";
    }

    private function root(): string
    {
        return "{$this->folder}/project-checkouts";
    }
}
