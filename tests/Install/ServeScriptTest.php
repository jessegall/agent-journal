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

    public function test_the_pages_have_all_their_workers_from_the_start(): void
    {
        $folder = $this->scriptFolder();

        $lines = $this->start($folder, "{$folder}/no-such-folder");

        $this->assertSame(['artisan', 'octane:frankenphp'], array_slice($lines, 0, 2));
        $this->assertContains('--workers=4', $lines);
        $this->assertContains('--max-requests=5000', $lines);
    }

    public function test_each_group_of_workers_grows_no_further_than_its_own_limit(): void
    {
        $settings = File::get(base_path('.docker/app/Caddyfile'));

        $groups = Str::matchAll('/name (\\w+\\s+num \\d+\\s+max_threads \\d+)/', $settings)
            ->map(static fn (string $group): string => Str::squish($group));

        $this->assertSame([
            'sharing num 1 max_threads 2',
            'demos num 1 max_threads 2',
            'agents num 4 max_threads 4',
            'transfers num 4 max_threads 4',
        ], $groups->all());

        // The pages too, whose number serve.sh gives.
        $this->assertMatchesRegularExpression('/WORKER_DIRECTIVE\\}\\s+#.+\\s+max_threads 4\\n/', $settings);
        $this->assertSame(5, substr_count($settings, 'max_threads'));
    }

    public function test_each_start_writes_both_secrets_of_the_connection_service_anew(): void
    {
        $folder = $this->scriptFolder();
        $keys = "{$folder}/keys";

        File::makeDirectory($keys);

        $this->start($folder, $keys);

        $first = [File::get("{$keys}/to-service"), File::get("{$keys}/to-journal")];

        $this->start($folder, $keys);

        $second = [File::get("{$keys}/to-service"), File::get("{$keys}/to-journal")];

        foreach ([...$first, ...$second] as $secret) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $secret);
        }

        $this->assertCount(4, array_unique([...$first, ...$second]));
        $this->assertSame([], File::glob("{$keys}/.*.new"));
    }

    public function test_the_journal_starts_where_no_secret_can_be_written(): void
    {
        $folder = $this->scriptFolder();

        $this->assertContains('artisan', $this->start($folder, "{$folder}/no-such-folder"));
    }

    /**
     * Starts the script and gives how it started the server, a line for each word.
     *
     * @param  string  $folder
     * @param  string  $keys
     * @return list<string>
     */
    private function start(string $folder, string $keys): array
    {
        File::put("{$folder}/bin/php", "#!/bin/sh\nprintf '%s\\n' \"\$@\"\n");

        File::chmod("{$folder}/bin/php", 0755);

        $environment = [
            ...$this->environmentIn($folder),
            'JOURNAL_CONNECTIONS_FOLDER' => $keys,
        ];
        $run = Process::env($environment)->run(['sh', base_path('.docker/app/serve.sh')]);

        $this->assertTrue($run->successful(), $run->errorOutput());

        return explode("\n", trim($run->output()));
    }

    public function test_what_agents_call_and_what_carries_large_files_has_workers_of_its_own(): void
    {
        $settings = File::get(base_path('.docker/app/Caddyfile'));
        $groups = Str::matchAll('/name (\\w+)\\s+num 4\\s+max_threads 4\\s+match .+/', $settings)->all();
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
        $listed = explode(' ', Str::match('/^:54701 \\{\\s+import no_worker\\s+import no_demo_names\\s+@other not path (.+)$/m', $door));

        return array_values(array_diff($listed, ['/up', '/file-edits']));
    }

    public function test_the_server_leaves_compiled_code_off_the_disk_as_its_threads_crash_while_they_write_it(): void
    {
        $this->assertStringContainsString('php_ini opcache.file_cache ""', File::get(base_path('.docker/app/Caddyfile')));
    }

    public function test_public_sharing_requests_have_workers_of_their_own(): void
    {
        $settings = File::get(base_path('.docker/app/Caddyfile'));

        $this->assertMatchesRegularExpression(
            '~name sharing\s+num 1\s+max_threads 2\s+match /machine-tunnel/check /journal-invites/\* /journal-links/\*~',
            $settings,
        );
    }

    public function test_the_background_worker_can_write_the_tunnel_switch(): void
    {
        $compose = File::get(base_path('compose.yaml'));
        $workers = Str::between($compose, '    background:', '    images:');

        $this->assertStringContainsString('./storage/installation/tunnel-switch:/app/storage/installation/tunnel-switch', $workers);
    }
}
