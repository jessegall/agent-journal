<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Scripts;

use Illuminate\Support\Facades\Process;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('.docker/app/tunnel-client.php')]
final class TunnelClientScriptTest extends EngineTestCase
{
    private const string UP = "tunnel up\n";

    private string $socket;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->socket = sys_get_temp_dir().'/tunnel-'.bin2hex(random_bytes(4)).'.sock';
    }

    #[Override]
    protected function tearDown(): void
    {
        @unlink($this->socket);

        parent::tearDown();
    }

    public function test_it_stays_while_the_program_prints_nothing(): void
    {
        $server = stream_socket_server("unix://{$this->socket}");
        $command = [PHP_BINARY, '-d', 'default_socket_timeout=1', base_path('.docker/app/tunnel-client.php'), $this->socket];
        $client = Process::input("{}\n")->start($command);
        $service = stream_socket_accept($server, 10);
        fgets($service);

        $this->assertSame(0, $this->closedBy($service), 'The client gave up on a silent program.');

        fwrite($service, self::UP);
        fclose($service);

        $this->assertSame(self::UP, $client->wait()->output());
    }

    /**
     * How many of the connections the client closed, after a silence longer than its socket limit of a second.
     *
     * @param  resource  $service
     */
    private function closedBy($service): int
    {
        $read = [$service];
        $write = $except = [];

        return stream_select($read, $write, $except, 1, 500_000);
    }
}
