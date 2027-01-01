<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use Illuminate\Container\Attributes\Config;

/**
 * Where each run of a demo has its private socket.
 */
final readonly class DemoSockets
{
    public const string SOCKET_NAME = 'app.sock';

    public function __construct(
        #[Config('demos.sockets_folder')]
        private string $root,
    ) {}

    /**
     * The folder of one run.
     */
    public function folderOf(string $demoId, int $run): string
    {
        return "{$this->root}/{$demoId}-{$run}";
    }

    /**
     * The socket of one run.
     */
    public function pathOf(string $demoId, int $run): string
    {
        return $this->folderOf($demoId, $run).'/'.self::SOCKET_NAME;
    }
}
