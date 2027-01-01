<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Covers the addresses of the guests of chats at the front door: who answers them, and what goes through.
 */
#[TestSubject('.docker/web/GuestChatCaddyfile')]
final class GuestChatDoorTest extends EngineTestCase
{
    use AsksCaddy;

    private const array ASKS = [
        'Host' => 'journal.example',
        'Origin' => 'https://journal.example',
        'Sec-Fetch-Site' => 'same-origin',
        'Sec-Fetch-Mode' => 'same-origin',
        'Sec-Fetch-Dest' => 'empty',
        'Journal-Guest' => '1',
    ];

    public function test_the_policy_names_the_script_and_style_of_the_page(): void
    {
        $page = File::get(base_path('.docker/web/guest-chat.html'));
        $rules = File::get(base_path('.docker/web/GuestChatCaddyfile'));

        foreach (['script', 'style'] as $tag) {
            $digest = base64_encode(hash('sha256', Str::between($page, "<{$tag}>", "</{$tag}>"), true));

            $this->assertStringContainsString("{$tag}-src 'sha256-{$digest}'", $rules);
        }
    }

    #[TestWith(['.docker/web/Caddyfile', 54700])]
    #[TestWith(['.docker/web/Caddyfile', 54701])]
    #[TestWith(['.docker/web/Caddyfile', 54710])]
    #[TestWith(['installer/helm/journal/files/Caddyfile', 54710])]
    public function test_no_other_door_answers_a_guest(string $file, int $port): void
    {
        $this->assertSame('404', $this->answerOf($file, $port, 'GET', '/guest'));
        $this->assertSame('404', $this->answerOf($file, $port, 'POST', '/guest/watch'));
    }

    public function test_the_page_is_the_fixed_one_and_allows_its_own_style_alone(): void
    {
        [$caddy, $server, $socket, $address] = $this->startDoorOfGuests();

        try {
            $page = File::get(base_path('.docker/web/guest-chat.html'));
            $answer = Http::withHeaders(['Host' => 'journal.example'])->get("http://{$address}/guest");
            $style = Str::between($page, '<style>', '</style>');
            $hash = base64_encode(hash('sha256', $style, true));

            $this->assertSame($page, $answer->body());
            $this->assertStringContainsString("style-src 'sha256-{$hash}'", $answer->header('Content-Security-Policy'));
            $this->assertSame('no-referrer', $answer->header('Referrer-Policy'));
            $this->assertSame(404, Http::withHeaders(['Host' => 'journal.example'])->get("http://{$address}/guest?a=1")->status());
        } finally {
            $this->stopDoor($caddy, $server, $socket);
        }
    }

    public function test_a_guest_sends_the_cookies_of_guests_and_no_other(): void
    {
        [$caddy, $server, $socket, $address] = $this->startDoorOfGuests();

        try {
            $cookie = 'journal_session=secret; __Host-Guest-abc=def; XSRF-TOKEN=token';
            [$sent, $client] = $this->passedOn($server, $address, self::ASKS + ['Cookie' => $cookie]);

            $this->assertStringContainsString('__Host-Guest-abc=def', $sent);
            $this->assertStringContainsString('Journal-View-Door: tunnel', $sent);
            $this->assertStringNotContainsString('journal_session', $sent);
            $this->assertStringNotContainsString('XSRF', $sent);
            $this->assertStringContainsString('__Host-Guest-abc=new', $client);
        } finally {
            $this->stopDoor($caddy, $server, $socket);
        }
    }

    #[TestWith(['Journal-Guest'])]
    #[TestWith(['Sec-Fetch-Site'])]
    public function test_a_request_without_its_own_headers_goes_nowhere(string $missing): void
    {
        [$caddy, $server, $socket, $address] = $this->startDoorOfGuests();

        try {
            $headers = self::ASKS;
            unset($headers[$missing]);
            $answer = $this->ask($headers)->post("http://{$address}/guest/watch");

            $this->assertSame(404, $answer->status());
        } finally {
            $this->stopDoor($caddy, $server, $socket);
        }
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function ask(array $headers): PendingRequest
    {
        return Http::withHeaders($headers)->withBody('{"handle":"x"}', 'application/json')->timeout(5);
    }

    /**
     * What reaches the program for one request, and what the visitor gets back for its answer.
     *
     * @param  resource  $server
     * @param  array<string, string>  $headers
     * @return array{string, string}
     */
    private function passedOn($server, string $address, array $headers): array
    {
        $lines = [];

        foreach ($headers as $name => $value) {
            $lines[] = "{$name}: {$value}";
        }

        $client = stream_socket_client("tcp://{$address}");

        $this->assertIsResource($client);

        $head = implode("\r\n", $lines);
        fwrite($client, "POST /guest/watch HTTP/1.1\r\n{$head}\r\nContent-Type: application/json\r\n"
            ."Content-Length: 14\r\nConnection: close\r\n\r\n{\"handle\":\"x\"}");

        $program = stream_socket_accept($server, 5);

        $this->assertIsResource($program);

        stream_set_timeout($program, 3);
        $sent = '';

        while (($line = fgets($program)) !== false && $line !== "\r\n") {
            $sent .= $line;
        }

        fread($program, 14);
        fwrite($program, "HTTP/1.1 200 OK\r\nConnection: close\r\nSet-Cookie: __Host-Guest-abc=new; Path=/\r\n"
            ."Content-Length: 2\r\n\r\n{}");
        fclose($program);

        stream_set_timeout($client, 3);
        $received = (string) stream_get_contents($client);
        fclose($client);

        return [$sent, $received];
    }

    /**
     * The door of the guests alone, with a socket in the place of their program.
     *
     * @return array{Process, resource, string, string}
     */
    private function startDoorOfGuests(): array
    {
        $listener = stream_socket_server('tcp://127.0.0.1:0');

        $this->assertIsResource($listener);

        $address = (string) stream_socket_get_name($listener, false);

        fclose($listener);

        $socket = sys_get_temp_dir().'/'.Str::random(12).'.sock';
        $server = stream_socket_server("unix://{$socket}");

        $this->assertIsResource($server);

        $settings = base_path('tests/Fixtures/Install/GuestChatCaddyfile');
        $caddy = new Process(['frankenphp', 'run', '--config', $settings, '--adapter', 'caddyfile'], null, [
            'GUEST_TEST_PORT' => Str::afterLast($address, ':'),
            'JOURNAL_ARTIFACT_VIEWER_PAGE' => base_path('.docker/web'),
            'JOURNAL_GUEST_SOCKET' => 'unix/'.$socket,
        ], timeout: 20);

        $caddy->start();

        $ready = $caddy->waitUntil(
            static fn (string $type, string $output): bool => str_contains($output, 'serving initial configuration'),
        );

        $this->assertTrue($ready, $caddy->getErrorOutput());

        return [$caddy, $server, $socket, $address];
    }

    /**
     * @param  resource  $server
     */
    private function stopDoor(Process $caddy, $server, string $socket): void
    {
        $caddy->stop();
        fclose($server);
        File::delete($socket);
    }
}
