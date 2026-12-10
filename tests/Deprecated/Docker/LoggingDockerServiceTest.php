<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use Illuminate\Log\LogManager;
use PHPUnit\Framework\Attributes\Test;
use Tests\Deprecated\Docker\DockerTestCase;

/**
 * The Docker service the journal uses writes every call to the docker log channel, with the container it was for and
 * how long it took, while the Docker service it hands the call to logs nothing.
 */
final class LoggingDockerServiceTest extends DockerTestCase
{
    private const string IMAGE = 'alpine:3.20';

    private string $logFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logFile = sys_get_temp_dir().'/docker-log-'.bin2hex(random_bytes(6)).'.log';
        config(['logging.channels.docker' => ['driver' => 'single', 'path' => $this->logFile, 'level' => 'info']]);
        $this->app->make(LogManager::class)->forgetChannel('docker');
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);

        parent::tearDown();
    }

    #[Test]
    public function each_call_is_logged_when_it_starts_and_when_it_is_done(): void
    {
        $container = $this->start(self::IMAGE, ['true']);
        $this->docker()->exitCodeOf($container->id);

        $lines = array_filter(explode("\n", (string) file_get_contents($this->logFile)));
        $subjects = array_map(fn (string $line) => $this->contextOf($line)['subject'] ?? null, $lines);
        $timed = array_filter($lines, fn (string $line) => isset($this->contextOf($line)['milliseconds']));

        $this->assertContains($container->name, $subjects);
        $this->assertContains($container->id, $subjects);
        $this->assertNotEmpty($timed);
    }

    /**
     * The context a log line carries, as the JSON at its end.
     *
     * @return array<string, mixed>
     */
    private function contextOf(string $line): array
    {
        $json = substr($line, (int) strrpos($line, ' {') + 1);
        $context = json_decode(rtrim($json, ' []'), true);

        return is_array($context) ? $context : [];
    }
}
