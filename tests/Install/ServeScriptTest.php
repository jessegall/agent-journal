<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Drivers\RunsAgentScripts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The start of the web server, beside a mock php that prints how it is started on a machine with so many processors.
 */
#[TestSubject('.docker/app/serve.sh')]
final class ServeScriptTest extends EngineTestCase
{
    use RunsAgentScripts;

    #[DataProvider('machines')]
    public function test_it_starts_two_workers_for_each_processor_and_eight_at_most(
        int $processors,
        int $workers,
    ): void {
        $folder = $this->scriptFolder();

        File::put("{$folder}/bin/nproc", "#!/bin/sh\necho {$processors}\n");
        File::put("{$folder}/bin/php", "#!/bin/sh\nprintf '%s\\n' \"\$@\"\n");
        File::chmod("{$folder}/bin/nproc", 0755);
        File::chmod("{$folder}/bin/php", 0755);

        $environment = $this->environmentIn($folder);
        $lines = explode("\n", trim(Process::env($environment)->run(['sh', base_path('.docker/app/serve.sh')])->output()));

        $this->assertSame(['artisan', 'octane:frankenphp'], array_slice($lines, 0, 2));
        $this->assertContains("--workers={$workers}", $lines);
        $this->assertContains('--max-requests=5000', $lines);
    }

    public function test_the_server_leaves_compiled_code_off_the_disk_as_its_threads_crash_while_they_write_it(): void
    {
        $this->assertStringContainsString('php_ini opcache.file_cache ""', File::get(base_path('.docker/app/Caddyfile')));
    }

    /**
     * How many processors a machine has, and the workers it starts with.
     *
     * @return array<string, array{int, int}>
     */
    public static function machines(): array
    {
        return ['a server with one processor' => [1, 2], 'a server with many processors' => [32, 8]];
    }
}
