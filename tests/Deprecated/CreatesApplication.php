<?php

declare(strict_types=1);

namespace Tests\Deprecated;

use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Tests\Deprecated\Support\HookDatabase;

/**
 * The application Laravel's parallel runner boots for each process before any worker runs; it checks the base hook
 * database first, so a wrong or missing base database is refused before Laravel creates a worker database.
 */
trait CreatesApplication
{
    public function createApplication(): Application
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        $app->make('config')->set(RootFolder::IntegrationCredentials->rootSetting(), null);

        HookDatabase::validateBase($app);

        return $app;
    }
}
