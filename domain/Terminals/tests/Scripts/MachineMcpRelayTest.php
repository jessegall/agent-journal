<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/resources/terminal/mcp-relay.sh')]
final class MachineMcpRelayTest extends EngineTestCase
{
    public function test_the_relay_preserves_request_ids_and_uses_the_pin_and_the_run_key(): void
    {
        $folder = sys_get_temp_dir().'/mcp-relay-'.Str::random(8);
        File::ensureDirectoryExists($folder.'/lib');
        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));
        File::copy(base_path('domain/Terminals/resources/terminal/mcp-relay.sh'), $folder.'/relay.sh');
        File::copy(base_path('resources/terminal/lib/signed-request.sh'), $folder.'/lib/signed-request.sh');
        File::copy(base_path('resources/terminal/lib/texts.sh'), $folder.'/lib/texts.sh');
        File::put($folder.'/origin', "https://host.local:54719\n");
        $this->fakeCurl($folder);

        $token = str_repeat('a', 64);
        $pin = 'sha256//'.base64_encode(str_repeat('b', 32));
        $request = '{"jsonrpc":"2.0","id":"test-id","method":"tools/list"}';
        $result = Process::path($folder)->env([
            'PATH' => $folder.':'.getenv('PATH'),
            'JOURNAL_TOKEN' => $token,
            'JOURNAL_TLS_PIN' => $pin,
            'JOURNAL_ORIGIN_FILE' => $folder.'/origin',
        ])->input($request."\n")->run(['sh', $folder.'/relay.sh']);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame('test-id', json_decode($result->output(), true, flags: JSON_THROW_ON_ERROR)['id']);
        $this->assertStringContainsString('https://host.local:54719/agent/mcp/v1', File::get($folder.'/arguments'));
        $this->assertStringContainsString($pin, File::get($folder.'/arguments'));
        $this->assertStringNotContainsString($token, File::get($folder.'/arguments'));
        $this->assertStringContainsString($token, File::get($folder.'/headers'));
        $this->assertSame($request."\n", File::get($folder.'/body'));
    }

    /**
     * Receives the request and replies with a result for the same id through an event stream.
     */
    private function fakeCurl(string $folder): void
    {
        $script = <<<'SH'
            #!/bin/sh
            cat > headers
            printf '%s\n' "$@" > arguments
            while [ "$#" -gt 0 ]; do
                case "$1" in
                    --data-binary) cp "${2#@}" body; shift ;;
                    --output) response=$2; shift ;;
                esac
                shift
            done
            jq -r '"data: \({jsonrpc, id, result: {tools: []}} | @json)\n"' body > "$response"
            printf '%s' text/event-stream

            SH;
        File::put($folder.'/curl', $script);
        File::chmod($folder.'/curl', 0755);
    }
}
