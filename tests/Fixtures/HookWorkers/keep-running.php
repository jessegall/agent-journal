<?php

declare(strict_types=1);

use App\Engine\Sessions\HookWorkerPool;

$root = dirname(__DIR__, 3);

require $root.'/vendor/autoload.php';

(new HookWorkerPool())->run(1, static function () use ($root): never {
    pcntl_sigprocmask(SIG_BLOCK, [SIGTERM]);

    $script = $root.'/config/queue.php';
    $shared = opcache_is_script_cached($script);

    if (! $shared) {
        opcache_compile_file($script);
    }

    printf("%d %d\n", posix_getpid(), $shared);
    pcntl_sigwaitinfo([SIGTERM]);

    exit(0);
});
