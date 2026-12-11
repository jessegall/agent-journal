<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\MiddlewareRegistration\Commands\RegisterMiddleware;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<mixed>
 */
final readonly class RegisterMiddlewareCommand extends Command
{
    public function __construct() {}
}
