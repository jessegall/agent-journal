<?php

declare(strict_types=1);

namespace Tests\Support\TimeLimits;

use Illuminate\Container\Container;
use Illuminate\Contracts\Console;
use Illuminate\Contracts\Http;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Http\Request;
use Illuminate\Queue\Queue;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Compilers\BladeCompiler;

/**
 * Starts the program once before the first test, so no test pays for that within its time limit.
 */
final class ProgramWarmUp
{
    /**
     * Boots an application, loads what its first request and page need, and drops it again.
     *
     * @return float the seconds it took
     */
    public static function run(string $root): float
    {
        $start = hrtime(true);

        /**
         * @var Application $app
         */
        $app = require "{$root}/bootstrap/app.php";

        $app->make(Console\Kernel::class)->bootstrap();
        $app->make(Http\Kernel::class)->handle(Request::create('/up'));
        $app->make('router')->getRoutes()->compile();
        $app->make(BladeCompiler::class)->compile($app->resourcePath('views/app.blade.php'));

        self::drop($app);

        return (hrtime(true) - $start) / 1e9;
    }

    /**
     * Takes back what booting the application left in the process.
     */
    private static function drop(Application $app): void
    {
        restore_error_handler();
        restore_exception_handler();

        HandleExceptions::forgetApp();
        RegisterProviders::flushState();
        Model::clearBootedModels();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Queue::createPayloadUsing(null);

        $app->flush();

        Container::setInstance(null);
    }
}
