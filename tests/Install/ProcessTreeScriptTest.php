<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\RequiresOperatingSystemFamily;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

#[TestSubject('installer/lib/process-tree.sh')]
final class ProcessTreeScriptTest extends EngineTestCase
{
    #[RequiresOperatingSystemFamily('Linux')]
    public function test_a_machine_without_pgrep_stops_the_programs_a_process_started_too(): void
    {
        $world = RecordedDocker::missing();
        $library = base_path('installer/lib/process-tree.sh');

        // The program in the background is one deeper than the process that is stopped, and holds the output open.
        File::put("{$world->home}/script.sh", <<<SH
            . '{$library}'
            command() { return 1; }
            work() { sleep 30; echo went on; }
            { work & echo \$! > "\$HOME/number"; wait; } | cat &
            until [ -s "\$HOME/number" ] && [ -n "\$(list_child_processes "\$(cat "\$HOME/number")")" ]; do :; done
            stop_process_tree "\$(cat "\$HOME/number")"
            wait
            SH);

        $run = $world->run("{$world->home}/script.sh");

        $world->stop();

        $this->assertStringNotContainsString('went on', $run->output);
    }
}
