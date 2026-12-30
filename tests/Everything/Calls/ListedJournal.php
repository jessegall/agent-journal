<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Foundation\Application;
use Tests\Support\Extensions\WalkedExtension;

/**
 * The application the lists of what there is to call are read from, made once for a process. Each test starts one of
 * its own.
 */
final class ListedJournal
{
    private static Application|null $app = null;

    /**
     * The application, ready to be asked.
     */
    public static function app(): Application
    {
        if (self::$app === null) {
            self::$app = require dirname(__DIR__, 3).'/bootstrap/app.php';

            WalkedExtension::boot(self::$app);

            self::$app->make(Kernel::class)->bootstrap();

            restore_error_handler();
            restore_exception_handler();
        }

        return self::$app;
    }
}
