<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Where everybody reaches the journal, nobody holds a request of the app by sending it slowly.
 */
#[TestSubject('.docker/web/Caddyfile')]
final class FrontDoorTest extends EngineTestCase
{
    use AsksCaddy;

    private const string CUSTOM_SERVER = '.docker/web/Caddyfile';

    private const string CLUSTER = 'installer/helm/journal/files/Caddyfile';

    private const string HOME_NETWORK = '.docker/web/NetworkCaddyfile';

    private const string MACHINES = '.docker/web/ConnectCaddyfile';

    #[TestWith([54700])]
    #[TestWith([54707])]
    #[TestWith([54443])]
    public function test_artifact_posts_have_a_socket_of_their_own(int $port): void
    {
        $viewer = $this->proxyTo(self::CUSTOM_SERVER, $port, 'unix//run/artifact-viewer/viewer.sock');

        $this->assertNotEmpty($viewer);
        $this->assertContains('Cookie', $viewer['headers']['request']['delete']);
        $this->assertContains('Authorization', $viewer['headers']['request']['delete']);
    }

    public function test_the_fixed_view_page_uses_only_its_own_script_and_style(): void
    {
        $page = File::get(base_path('.docker/web/artifact-view.html'));
        $settings = File::get(base_path('.docker/web/ArtifactViewCaddyfile'));

        foreach (['script', 'style'] as $element) {
            $content = Str::between($page, "<{$element}>", "</{$element}>");
            $hash = base64_encode(hash('sha256', $content, true));

            $this->assertStringContainsString("{$element}-src 'sha256-{$hash}'", $settings);
        }
    }

    public function test_the_viewer_routes_respond_at_the_front_door(): void
    {
        $listener = stream_socket_server('tcp://127.0.0.1:0');

        $this->assertIsResource($listener);

        $address = (string) stream_socket_get_name($listener, false);
        $port = Str::afterLast($address, ':');

        fclose($listener);

        $socket = sys_get_temp_dir().'/'.Str::random(12).'.sock';
        $server = stream_socket_server("unix://{$socket}");

        $this->assertIsResource($server);

        $settings = base_path('tests/Fixtures/Install/ArtifactViewCaddyfile');

        $caddy = new Process(['frankenphp', 'run', '--config', $settings, '--adapter', 'caddyfile'], null, [
            'VIEWER_TEST_PORT' => $port,
            'JOURNAL_ARTIFACT_VIEWER' => 'on',
            'JOURNAL_ARTIFACT_VIEWER_PAGE' => base_path('.docker/web'),
            'JOURNAL_ARTIFACT_VIEWER_SOCKET' => 'unix/'.$socket,
        ], timeout: 10);

        $caddy->start();

        try {
            $ready = $caddy->waitUntil(static fn (string $type, string $output): bool => str_contains($output, 'serving initial configuration'));

            $this->assertTrue($ready, $caddy->getErrorOutput());

            $base = "http://{$address}";
            $host = ['Host' => 'journal.example'];
            $response = Http::withHeaders($host)->get($base.'/view?from=message');

            $this->assertSame(200, $response->status(), $response->body());
            $this->assertSame(File::get(base_path('.docker/web/artifact-view.html')), $response->body());
            $this->assertSame('same-origin', $response->header('Cross-Origin-Opener-Policy'));
            $this->assertStringContainsString('https://journal.example/view/open', $response->header('Content-Security-Policy'));
            $this->assertSame('', $response->header('ETag'));

            $denied = Http::withHeaders($host)->get($base.'/view/screen');

            $this->assertSame(404, $denied->status());
            $this->assertSame('()', $denied->header('Connection-Allowlist'));
            $this->assertSame(404, Http::withHeaders($host)->post($base.'/view/open')->status());
            $this->assertSame(404, Http::withHeaders($host)->get($base.'/%76iew')->status());

            $this->assertSame(404, Http::withHeaders([
                ...$host,
                'Range' => 'bytes=0-8',
            ])->get($base.'/view')->status());

            $oversize = Http::withHeaders($host)->withBody(str_repeat('a', 1025), 'application/json');

            $this->assertSame(413, $oversize->post($base.'/view/open')->status());

            $client = new Process([
                'curl',
                '--silent',
                '--include',
                '--max-time',
                '5',
                '-H',
                'Host: journal.example',
                '-H',
                'Origin: null',
                '-H',
                'Sec-Fetch-Site: same-origin',
                '-H',
                'Sec-Fetch-Mode: navigate',
                '-H',
                'Sec-Fetch-Dest: iframe',
                '-H',
                'Cookie: test-marker',
                '--data',
                'ticket=fixture',
                $base.'/view/screen',
            ]);

            $client->start();

            $viewer = stream_socket_accept($server, 3);

            $this->assertIsResource($viewer, $client->getOutput());

            stream_set_timeout($viewer, 3);

            $request = '';

            while (($line = fgets($viewer)) !== false && $line !== "\r\n") {
                $request .= $line;
            }

            $this->assertStringContainsString('Journal-View-Host: journal.example', $request);
            $this->assertStringNotContainsString('test-marker', $request);

            fwrite($viewer, "HTTP/1.1 200 OK\r\nContent-Type: text/plain\r\nContent-Length: 9\r\n"
                ."Set-Cookie: fixture=1\r\nContent-Security-Policy: fixture\r\nConnection: close\r\n\r\n<p>OK</p>");

            fclose($viewer);

            $this->assertSame(0, $client->wait());

            $answer = strtolower($client->getOutput());

            $this->assertStringContainsString('content-type: text/html; charset=utf-8', $answer);
            $this->assertStringContainsString("content-security-policy: sandbox; default-src 'none'", $answer);
            $this->assertStringContainsString('connection-allowlist: ()', $answer);
            $this->assertStringNotContainsString('set-cookie', $answer);
            $this->assertStringNotContainsString('content-security-policy: fixture', $answer);
        } finally {
            $caddy->stop();

            fclose($server);

            File::delete($socket);
        }
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    #[TestWith(['.docker/app/Caddyfile'])]
    public function test_error_logs_leave_out_request_addresses(string $file): void
    {
        $settings = File::get(base_path($file));

        $this->assertMatchesRegularExpression('~format filter\s*\{\s*wrap console\s*fields\s*\{\s*request>uri delete~', $settings);
    }

    /**
     * What programs and agents call with a key of their own, which no page needs, and the first setup, open to anyone.
     *
     * @var list<string>
     */
    private const array PROGRAM_PATHS = [
        '/agent/*',
        '/git/*',
        '/hooks/*',
        '/line-tokens/*',
        '/machines/connect',
        '/machines/next',
        '/projects/docker',
        '/setup',
        '/setup/code',
        '/setup/email',
        '/setup/name',
        '/setup/open/*',
        '/setup/password',
        '/shell-segments/*',
        '/terminal/*',
    ];

    #[TestWith([self::CLUSTER, [':54708', ':54707']])]
    #[TestWith([self::CUSTOM_SERVER, [':54700', ':54707', '{$JOURNAL_SITE}']])]
    public function test_each_public_port_cuts_off_who_sends_a_form_or_a_file_too_slowly(
        string $file,
        array $publicPorts,
    ): void {
        $settings = File::get(base_path($file));

        foreach ($publicPorts as $port) {
            $this->assertMatchesRegularExpression('/^\s*import visitors$/m', self::blockOf($port, $settings), $port);
        }

        $limit = '/^\ttimeouts \{\s*read_timeout [1-9]\d*s [1-9]\d*\s*\}/m';

        $this->assertMatchesRegularExpression($limit, self::blockOf('(visitors)', $settings));
    }

    #[TestWith([self::CLUSTER, ':54707', '/^\s*respond 404$/m'])]
    #[TestWith([self::CLUSTER, ':54700', '/^\s*respond 404$/m'])]
    #[TestWith([self::CUSTOM_SERVER, ':54707', '/^\s*respond 404$/m'])]
    #[TestWith([self::MACHINES, 'https://:54719', '/^\s*respond 404$/m'])]
    #[TestWith([self::CUSTOM_SERVER, ':54701', '/^\s*respond @other 404$/m'])]
    #[TestWith([self::CUSTOM_SERVER, ':54716', '/^\s*respond @other 404$/m'])]
    public function test_no_other_door_leads_to_the_screens_of_artifacts(
        string $file,
        string $port,
        string $refusal,
    ): void {
        $door = self::blockOf($port, File::get(base_path($file)));

        preg_match_all('/^\s*(?:@\w+ (?:not )?)?path (.+)$/m', $door, $named);

        $this->assertNotEmpty($named[1]);
        $this->assertMatchesRegularExpression($refusal, $door);

        foreach ($named[1] as $paths) {
            $this->assertFalse(Str::is(explode(' ', $paths), '/artifact-screens/01screen'), $paths);
        }
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_only_a_sender_the_app_knows_sends_more_than_the_door_itself_keeps(string $file): void
    {
        $door = self::blockOf('(visitors)', File::get(base_path($file)));

        $this->assertMatchesRegularExpression('/^\tforward_auth @large\b(?:\n\t\t.*|.)*?\n\t\turi \/sender$/m', $door);
        $this->assertMatchesRegularExpression('/^\trequest_body @unsized \{\s+max_size 1MiB\s+\}/m', $door);
        $this->assertStringContainsString('header_regexp Content-Length ^[0-9]{7,}$', $door);
        $this->assertStringNotContainsString('request_buffers', $door);
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_a_line_a_driver_keeps_open_holds_no_worker_of_the_app(string $file): void
    {
        $settings = File::get(base_path($file));
        $line = '/@tool_changes \{\s+path \/agent\/mcp\/v1\s+header Mcp-Method subscriptions\/listen\s+\}/';

        $this->assertMatchesRegularExpression($line, $settings);
        $this->assertMatchesRegularExpression('/^\s*(reverse_proxy|handle) @tool_changes [^}]*hooks:54711 /m', $settings);
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_a_sender_who_is_cut_off_does_not_close_the_app_for_everybody(string $file): void
    {
        $this->assertDoesNotMatchRegularExpression('/^\s*(fail_duration|max_fails)\b/m', File::get(base_path($file)));
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_the_address_of_a_visitor_is_the_first_from_the_right_that_is_no_proxy(string $file): void
    {
        $trusting = array_filter(
            $this->serversOf($file),
            static fn (array $server): bool => isset($server['trusted_proxies']),
        );

        $this->assertNotEmpty($trusting);

        foreach ($trusting as $server) {
            $this->assertSame(1, $server['trusted_proxies_strict'] ?? 0, implode(' ', $server['listen']));
        }
    }

    public function test_the_domain_listeners_trust_no_forwarded_address(): void
    {
        $settings = File::get(base_path(self::CUSTOM_SERVER));

        $this->assertMatchesRegularExpression('/servers :80 \{\s*\}/', $settings);
        $this->assertMatchesRegularExpression('/servers :443 \{\s*strict_sni_host\s*\}/', $settings);
    }

    #[TestWith([self::CLUSTER, 54708])]
    #[TestWith([self::MACHINES, 54719])]
    #[TestWith([self::CUSTOM_SERVER, 54700])]
    #[TestWith([self::CUSTOM_SERVER, 54443])]
    public function test_a_connection_service_that_is_away_looks_like_no_page(string $file, int $port): void
    {
        foreach ([502, 504] as $status) {
            $this->assertSame('404', $this->failedAnswerOf($file, $port, '/connect', $status), (string) $status);
        }
    }

    public function test_the_cluster_checks_the_name_before_it_passes_a_machine_on(): void
    {
        $this->assertSame('421', $this->answerOf(self::CLUSTER, 54708, 'GET', '/connect', ['Host' => 'other.example']));
        $this->assertSame('connections:54713', $this->answerOf(self::CLUSTER, 54708, 'GET', '/connect'));
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_the_connection_line_stays_out_of_the_access_log(string $file): void
    {
        $settings = File::get(base_path($file));

        $this->assertStringContainsString('@connect_line path /install/* /settings/machines/line /machines/connect', $settings);
        $this->assertStringContainsString('log_skip @connect_line', $settings);
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_the_tunnel_keeps_machine_requests_behind_an_explicit_allowlist(string $file): void
    {
        $settings = File::get(base_path($file));
        $tunnel = self::blockOf(':54707', $settings);
        $machines = self::blockOf('(machine_tunnel)', $settings);

        $this->assertStringContainsString('uri /machine-tunnel/check', $machines);
        $this->assertStringContainsString('request_header -Cookie', $tunnel);
        $this->assertStringContainsString('method GET', $tunnel);
        $this->assertStringContainsString('method POST', $tunnel);
        $this->assertStringContainsString('/machines/next /machines/snapshots', $tunnel);
        $this->assertStringNotContainsString('/login', str_replace('/terminal/sessions/login', '', $tunnel));
        $this->assertStringNotContainsString('/settings/*', $tunnel);
        $this->assertMatchesRegularExpression('/handle \{\n\s*respond 404\n\s*\}/', $tunnel);
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_the_closed_machine_tunnel_is_answered_before_the_app(string $file): void
    {
        $settings = File::get(base_path($file));

        $this->assertMatchesRegularExpression(
            '~route \{\s+@closed not vars \{file\./tunnel-switch/machine-tunnel\} on\s+respond @closed 404\s+forward_auth~',
            self::blockOf('(machine_tunnel)', $settings),
        );
    }

    #[TestWith([self::CLUSTER, ':54707'])]
    #[TestWith([self::CUSTOM_SERVER, ':54707'])]
    #[TestWith([self::MACHINES, 'https://:54719'])]
    public function test_a_connected_machine_reports_what_its_agents_changed_and_left_running(
        string $file,
        string $port,
    ): void {
        $door = self::blockOf($port, File::get(base_path($file)));

        $this->assertMatchesRegularExpression('/method POST\s+path [^\n]* \/file-edits /', $door);
        $this->assertMatchesRegularExpression('/method POST\s+path [^\n]* \/hooks\/journal\/terminal-commands /', $door);
        $this->assertMatchesRegularExpression('/method GET\s+path [^\n]* \/hooks\/journal\/terminal-work\/\* /', $door);
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_the_app_waits_for_the_largest_files_as_long_as_the_door_lets_them_come_in(string $file): void
    {
        $settings = File::get(base_path($file));
        $limits = parse_ini_string(File::get(base_path('.docker/app/php/requests.ini')));

        $start = Str::match('/read_timeout (\d+)s/', $settings);
        $bytesPerSecond = Str::match('/read_timeout \d+s (\d+)/', $settings);
        $megabytes = Str::match('/request_body @files \{\s+max_size (\d+)MiB/', $settings);
        $longest = (int) $start + (int) $megabytes * 1024 * 1024 / (int) $bytesPerSecond;

        $this->assertGreaterThanOrEqual($longest, (int) $limits['max_input_time']);
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_the_app_gets_a_form_once_its_first_part_came_in(string $file): void
    {
        $this->assertMatchesRegularExpression('/^\s*request_buffers 1MiB$/m', File::get(base_path($file)));
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_the_hooks_around_tools_go_to_rust_alone(string $file): void
    {
        $settings = File::get(base_path($file));

        $events = collect(['PreToolUse', 'PostToolUse', 'PostToolUseFailure'])
            ->map(static fn (string $event): string => 'header Journal-Hook-Event '.$event.'\s+')
            ->join('');

        $events = '/@tool_hooks \{\s+path \/hooks\/\*\s+'.$events.'\}/';
        $program = '/reverse_proxy (@tool_hooks )?hooks:54711 \{[^{}]*import hooks_program\s/';
        $health = '/health_uri \/up\s[^{}]*health_status 200\s/';

        $this->assertMatchesRegularExpression($events, $settings);
        $this->assertMatchesRegularExpression($program, $settings);
        $this->assertMatchesRegularExpression($health, self::blockOf('(hooks_program)', $settings));
        $this->assertDoesNotMatchRegularExpression('/handle_errors 503 \{\s+handle @tool_hooks/', $settings);
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_a_hook_reaches_rust_without_being_read_first(string $file): void
    {
        $settings = File::get(base_path($file));

        $program = Str::match('/hooks:54711 \{([^{}]*)/', $settings);
        $imported = Str::match('/import (\S+)/', $program);

        $read = $imported === '' ? $program : $program.self::blockOf("({$imported})", $settings);

        $this->assertNotSame('', $program);
        $this->assertStringNotContainsString('request_buffers', $read);
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_the_report_of_a_shell_line_goes_to_rust_and_never_straight_to_the_app(string $file): void
    {
        $settings = File::get(base_path($file));

        $this->assertMatchesRegularExpression(
            '/(reverse_proxy \/shell-segments\/line|handle \/shell-segments\/line \{\s+reverse_proxy) hooks:54711 \{/',
            $settings,
        );
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_the_files_an_agent_changed_go_to_rust_and_never_straight_to_the_app(string $file): void
    {
        $settings = File::get(base_path($file));

        $this->assertMatchesRegularExpression('/reverse_proxy (\/file-edits )?file-edits:54712\b/', $settings);
        $this->assertMatchesRegularExpression('/request_body \/file-edits \{\s+max_size 16MiB\s+\}/', $settings);
        $this->assertMatchesRegularExpression('/@(other not|callback) path [^\n]* \/file-edits /', $settings);

        $doors = str_replace(self::blockOf(':54716', $settings), '', $settings);

        $this->assertStringNotContainsString('/file-changes', $doors);
    }

    public function test_the_relay_for_rust_listens_on_no_published_address(): void
    {
        $relay = self::blockOf(':54716', File::get(base_path(self::CUSTOM_SERVER)));

        $this->assertStringContainsString('bind {$JOURNAL_APP_RELAY_BIND:127.0.0.1}', $relay);
    }

    public function test_the_door_for_machines_at_home_closes_by_its_switch_and_asks_no_php(): void
    {
        $settings = File::get(base_path(self::MACHINES));

        // Caddy answers a handle before a respond, unless both stand in a route.
        $this->assertStringContainsString('@closed vars {file./network/machines} off', $settings);
        $this->assertStringContainsString("route {\n\t\trespond @closed 404", $settings);
        $this->assertDoesNotMatchRegularExpression('/^\thandle\b/m', $settings);
        $this->assertStringNotContainsString('forward_auth', $settings);
    }

    public function test_the_home_network_gets_the_pages_alone_and_only_while_the_switch_is_on(): void
    {
        $door = self::blockOf('https://', File::get(base_path(self::HOME_NETWORK)));

        $this->assertStringContainsString("@closed not vars {file./network/switch} on\n\trespond @closed 404", $door);
        $this->assertStringContainsString('respond @programs 404', $door);

        foreach (self::PROGRAM_PATHS as $path) {
            $this->assertMatchesRegularExpression('~^\t@programs path .*'.preg_quote($path, '~').'( |$)~m', $door);
        }
    }

    public function test_the_home_network_reaches_the_journal_under_its_own_names_alone(): void
    {
        $door = self::blockOf('https://', File::get(base_path(self::HOME_NETWORK)));
        $names = Str::match('/^\t@strange not header_regexp Host (\S+)$/m', $door);

        $this->assertStringContainsString('respond @strange 404', $door);
        $this->assertSame(1, preg_match("/{$names}/", 'journal.local'));
        $this->assertSame(1, preg_match("/{$names}/", 'journal-2.local'));
        $this->assertSame(0, preg_match("/{$names}/", 'localhost'));
    }

    public function test_the_home_network_never_sees_the_code_an_error_shows(): void
    {
        $door = self::blockOf('https://', File::get(base_path(self::HOME_NETWORK)));

        $this->assertMatchesRegularExpression('/@broken status 500\s+handle_response @broken \{/', $door);
    }

    #[TestWith([self::CLUSTER, 54708])]
    #[TestWith([self::CUSTOM_SERVER, 54700])]
    #[TestWith([self::CUSTOM_SERVER, 54443])]
    public function test_the_connection_goes_to_its_service_before_every_other_rule_of_a_front_door(
        string $file,
        int $port,
    ): void {
        $large = ['Content-Length' => '20000000'];
        $proxy = $this->proxyTo($file, $port, 'connections:54713');

        $this->assertSame('connections:54713', $this->answerOf($file, $port, 'GET', '/connect'));
        $this->assertSame('404', $this->answerOf($file, $port, 'POST', '/connect'));
        $this->assertSame('404', $this->answerOf($file, $port, 'POST', '/connect', $large));
        $this->assertSame(['front'], $proxy['headers']['request']['set']['Journal-Door']);
        $this->assertSame(['{http.vars.client_ip}'], $proxy['headers']['request']['set']['Journal-Caller']);
        $this->assertSame(['Cookie', 'Authorization'], $proxy['headers']['request']['delete']);
        $this->assertSame(300_000_000_000, $proxy['stream_close_delay']);
    }

    #[TestWith([self::CLUSTER, 54700])]
    #[TestWith([self::CLUSTER, 54707])]
    #[TestWith([self::CLUSTER, 54708])]
    #[TestWith([self::CUSTOM_SERVER, 54700])]
    #[TestWith([self::CUSTOM_SERVER, 54443])]
    #[TestWith([self::CUSTOM_SERVER, 54701])]
    #[TestWith([self::CUSTOM_SERVER, 54707])]
    public function test_what_the_connection_service_asks_is_answered_at_no_door(string $file, int $port): void
    {
        $this->assertSame('404', $this->answerOf($file, $port, 'GET', '/machines/service/state'));
        $this->assertSame('404', $this->answerOf($file, $port, 'POST', '/machines/service/reports'));
    }

    #[TestWith([self::CLUSTER, 54700])]
    #[TestWith([self::CLUSTER, 54707])]
    #[TestWith([self::CUSTOM_SERVER, 54701])]
    #[TestWith([self::CUSTOM_SERVER, 54707])]
    #[TestWith([self::CUSTOM_SERVER, 54716])]
    public function test_no_other_door_of_the_server_leads_to_the_connection_service(string $file, int $port): void
    {
        $this->assertSame('404', $this->answerOf($file, $port, 'GET', '/connect'));
    }

    public function test_the_connection_service_asks_php_over_a_port_for_it_alone(): void
    {
        $asked = $this->answerOf(self::CUSTOM_SERVER, 54717, 'GET', '/machines/service/state');

        $this->assertSame('the app', $asked);
        $this->assertSame('404', $this->answerOf(self::CUSTOM_SERVER, 54717, 'GET', '/login'));

        $this->assertStringContainsString(
            'bind {$JOURNAL_CONNECTIONS_RELAY_BIND:127.0.0.1}',
            self::blockOf(':54717', File::get(base_path(self::CUSTOM_SERVER))),
        );
    }

    /**
     * What the file says between the braces of the block with the name.
     */
    private static function blockOf(string $name, string $settings): string
    {
        return Str::match('/^'.preg_quote($name, '/').' \{\n(.+?)^\}/ms', $settings);
    }
}
