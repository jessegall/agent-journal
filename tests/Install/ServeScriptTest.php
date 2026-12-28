<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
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

    public function test_what_agents_call_and_what_carries_large_files_has_workers_of_its_own(): void
    {
        $settings = File::get(base_path('.docker/app/Caddyfile'));
        $groups = Str::matchAll('/name (\\w+)\\s+num 4\\s+match .+/', $settings)->all();
        $patterns = explode(' ', Str::matchAll('/^\\s*match (.+)$/m', $settings)->implode(' '));

        $this->assertSame(['agents', 'transfers'], $groups);

        foreach ($this->addressesOfAgents() as $address) {
            $this->assertTrue(Str::is($patterns, $address), "{$address} stands in the line of the pages.");
        }

        foreach (['/up', '/chats/1', '/plugins/1', '/projects/1', '/login'] as $address) {
            $this->assertFalse(Str::is($patterns, $address), "{$address} stands in the line of the agents.");
        }
    }

    /**
     * What containers of agents may call at the front door, apart from what the programs in Rust answer.
     *
     * @return list<string>
     */
    private function addressesOfAgents(): array
    {
        $door = File::get(base_path('.docker/web/Caddyfile'));
        $listed = explode(' ', Str::match('/^:54701 \\{\\s+@other not path (.+)$/m', $door));

        return array_values(array_diff($listed, ['/up', '/file-edits']));
    }

    public function test_the_server_leaves_compiled_code_off_the_disk_as_its_threads_crash_while_they_write_it(): void
    {
        $this->assertStringContainsString('php_ini opcache.file_cache ""', File::get(base_path('.docker/app/Caddyfile')));
    }
}
