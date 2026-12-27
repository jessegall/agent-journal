<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The start of the signals Redis, beside a mock Redis that prints how it is started.
 */
#[TestSubject('.docker/signals/start.sh')]
final class SignalsStartScriptTest extends EngineTestCase
{
    use RunsAgentScripts;

    public function test_agents_may_only_add_and_the_listener_reads_with_a_password_made_at_the_start(): void
    {
        $folder = $this->scriptFolder();

        File::put("{$folder}/bin/docker-entrypoint.sh", "#!/bin/sh\nprintf '%s\\n' \"\$@\"\n");

        File::chmod("{$folder}/bin/docker-entrypoint.sh", 0755);

        $environment = [
            ...$this->environmentIn($folder),
            'JOURNAL_SIGNALS_FOLDER' => $folder,
        ];

        $lines = explode("\n", Process::env($environment)->run(['sh', base_path('.docker/signals/start.sh')])->output());

        $password = File::get("{$folder}/password");

        $this->assertMatchesRegularExpression('/^[0-9a-f]{48}$/', $password);
        $this->assertSame('allkeys-lru', $lines[array_search('--maxmemory-policy', $lines) + 1]);
        $this->assertSame('1mb', $lines[array_search('--proto-max-bulk-len', $lines) + 1]);
        $this->assertSame(['default', 'off'], array_slice($lines, array_search('default', $lines), 2));
        $this->assertSame(['nopass', '~signals', '-@all', '+xadd'], array_slice($lines, array_search('nopass', $lines), 4));
        $this->assertSame(['~signals', '-@all', '+xread', '+xdel'], array_slice($lines, array_search(">{$password}", $lines) + 1, 4));
    }
}
