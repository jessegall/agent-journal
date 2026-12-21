<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Drivers\RunsAgentScripts;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

/**
 * The start of the web server, beside a mock php that prints how it is started on a machine with so many processors.
 */
#[ScriptTest('.docker/app/serve.sh')]
final class ServeScriptTest extends EngineTestCase
{
    use RunsAgentScripts;

    #[DataProvider('machines')]
    public function test_it_starts_two_workers_for_each_processor_and_at_most_half_of_the_threads(
        int $processors,
        int $workers,
    ): void {
        $folder = $this->scriptFolder();

        File::put("{$folder}/bin/nproc", "#!/bin/sh\necho {$processors}\n");
        File::put("{$folder}/bin/php", "#!/bin/sh\nprintf '%s\\n' \"\$@\"\n");
        File::chmod("{$folder}/bin/nproc", 0755);
        File::chmod("{$folder}/bin/php", 0755);

        $environment = [...$this->environmentIn($folder), 'OCTANE_MAX_THREADS' => '32'];
        $lines = explode("\n", trim(Process::env($environment)->run(['sh', base_path('.docker/app/serve.sh')])->output()));

        $this->assertSame(['artisan', 'octane:frankenphp'], array_slice($lines, 0, 2));
        $this->assertContains("--workers={$workers}", $lines);
    }

    /**
     * How many processors a machine has, and the workers it starts with.
     *
     * @return array<string, array{int, int}>
     */
    public static function machines(): array
    {
        return ['a small server' => [2, 4], 'a server with many processors' => [32, 16]];
    }
}
