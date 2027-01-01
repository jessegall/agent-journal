<?php

declare(strict_types=1);

namespace Tests\Install;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

/**
 * Covers what every front door of the journal refuses before anything else.
 */
#[WalkerTest]
final class DoorRefusalsTest extends EngineTestCase
{
    use AsksCaddy;

    #[TestWith(['.docker/web/Caddyfile'])]
    #[TestWith(['.docker/web/NetworkCaddyfile'])]
    #[TestWith(['.docker/web/ConnectCaddyfile'])]
    #[TestWith(['installer/helm/journal/files/Caddyfile'])]
    public function test_no_door_answers_the_name_of_a_demo(string $file): void
    {
        $names = ['shop-k3f9.localhost:54720', 'shop-k3f9.localhost', 'A.B.LocalHost.:54700'];

        foreach ($this->portsOf($file) as $port) {
            foreach ($names as $name) {
                foreach (['/', '/up', '/view/open', '/connect', '/play'] as $path) {
                    $answer = $this->answerOf($file, $port, 'GET', $path, ['Host' => $name]);

                    $this->assertSame('404', $answer, "{$file} {$port} {$name}{$path}");
                }
            }
        }
    }

    #[TestWith(['.docker/web/Caddyfile'])]
    #[TestWith(['.docker/web/NetworkCaddyfile'])]
    #[TestWith(['.docker/web/ConnectCaddyfile'])]
    #[TestWith(['installer/helm/journal/files/Caddyfile'])]
    public function test_no_door_takes_a_path_behind_the_name_of_the_script_php_runs_as(string $file): void
    {
        $headers = ['Content-Length' => '20000000'];
        $paths = ['/frankenphp-worker.php/machines/service/state', '/frankenphp-worker.php/git/x'];

        foreach ($this->portsOf($file) as $port) {
            foreach ($paths as $path) {
                $this->assertSame('404', $this->answerOf($file, $port, 'GET', $path), "{$file} {$port} {$path}");
                $this->assertSame('404', $this->answerOf($file, $port, 'POST', $path, $headers), "{$file} {$port}");
            }
        }
    }
}
