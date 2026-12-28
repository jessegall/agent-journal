<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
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

    public function test_it_starts_a_fixed_number_of_workers_and_the_server_adds_none(): void
    {
        $folder = $this->scriptFolder();

        File::put("{$folder}/bin/php", "#!/bin/sh\nprintf '%s\\n' \"\$@\"\n");
        File::chmod("{$folder}/bin/php", 0755);

        $environment = $this->environmentIn($folder);
        $lines = explode("\n", trim(Process::env($environment)->run(['sh', base_path('.docker/app/serve.sh')])->output()));

        $this->assertSame(['artisan', 'octane:frankenphp'], array_slice($lines, 0, 2));
        $this->assertContains('--workers=4', $lines);
        $this->assertContains('--max-requests=5000', $lines);
        $this->assertStringNotContainsString('max_threads', File::get(base_path('.docker/app/Caddyfile')));
    }

    public function test_the_server_leaves_compiled_code_off_the_disk_as_its_threads_crash_while_they_write_it(): void
    {
        $this->assertStringContainsString('php_ini opcache.file_cache ""', File::get(base_path('.docker/app/Caddyfile')));
    }
}
