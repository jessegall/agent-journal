<?php

declare(strict_types=1);

namespace Domain\Screenshots\Tests\Browser;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use Reach;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Screenshots/resources/browser/gate.php')]
final class GateTest extends EngineTestCase
{
    private const string FOLDER = 'domain/Screenshots/resources/browser';

    #[DataProvider('hosts')]
    public function test_loopback_is_reached_only_when_written_out_and_names_only_when_public(
        string $host,
        bool $isOwnOpen,
        array $expected,
    ): void {
        require_once base_path(self::FOLDER.'/route.php');

        $this->assertSame($expected, Reach::allowedAddresses($host, $isOwnOpen));
    }

    /**
     * @return array<string, array{string, bool, list<string>}>
     */
    public static function hosts(): array
    {
        $own = ['127.0.0.1', '::1'];

        return [
            'localhost' => ['localhost', true, $own],
            'under localhost' => ['app.localhost.', true, $own],
            '127.x' => ['127.0.0.2', true, $own],
            'ipv6 loopback' => ['::1', true, $own],
            'localhost from a page outside' => ['localhost', false, []],
            '127 from a page outside' => ['127.0.0.1', false, []],
            'one number' => ['2130706433', true, []],
            'hexadecimal' => ['0x7f.1', true, []],
            'short' => ['127.1', true, []],
            'everything address' => ['0.0.0.0', true, []],
            'mapped loopback' => ['::ffff:127.0.0.1', true, []],
            'private' => ['10.0.0.1', true, []],
            'metadata' => ['169.254.169.254', true, []],
            'public' => ['93.184.215.14', false, ['93.184.215.14']],
        ];
    }

    public function test_the_name_of_the_machine_itself_is_refused_as_it_is_no_public_address(): void
    {
        require_once base_path(self::FOLDER.'/route.php');

        $this->assertSame([], Reach::allowedAddresses((string) gethostname(), true));
    }

    public function test_a_page_from_outside_cannot_call_the_containers_own_server(): void
    {
        $listener = stream_socket_server('tcp://127.0.0.1:0');
        $port = parse_url('tcp://'.stream_socket_get_name($listener, false), PHP_URL_PORT);

        $this->assertStringContainsString('403', $this->answerOf('https://example.com', "http://localhost:{$port}/"));
        $this->assertFalse(@stream_socket_accept($listener, 0));
        $answer = $this->answerOf('http://localhost', "localhost:{$port}");
        $this->assertStringContainsString('200 Connection established', $answer);
        $this->assertNotFalse(@stream_socket_accept($listener, 1));
    }

    /**
     * The first line a gate of this reach answers to a request for the target.
     */
    private function answerOf(string $address, string $target): string
    {
        $folder = sys_get_temp_dir().'/gate-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($folder);
        File::put("{$folder}/job.json", json_encode(['shots' => [['address' => $address]]], JSON_THROW_ON_ERROR));
        $gate = Process::path(base_path(self::FOLDER))->start([
            PHP_BINARY, 'gate.php', "{$folder}/job.json", "{$folder}/proxy.sock",
        ]);
        $printed = '';

        try {
            $gate->waitUntil(static function (string $type, string $output) use (&$printed): bool {
                $printed .= $output;

                return str_contains($printed, "ready\n");
            });

            $client = stream_socket_client("unix://{$folder}/proxy.sock");
            $method = str_starts_with($target, 'http') ? 'GET' : 'CONNECT';

            fwrite($client, "{$method} {$target} HTTP/1.1\r\nHost: localhost\r\n\r\n");

            return (string) fgets($client);
        } finally {
            $gate->stop();
            File::deleteDirectory($folder);
        }
    }
}
