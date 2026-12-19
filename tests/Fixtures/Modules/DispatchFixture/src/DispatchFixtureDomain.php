<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Bus\CommandScope;
use App\Deprecated\Bus\Contracts\CommandMiddlewareProvider;
use App\Deprecated\Bus\Contracts\CommandProvider;
use App\Deprecated\Bus\MiddlewareDeclaration;
use App\Engine\Domains\Contracts\Domain;
use Tests\Fixtures\Modules\DispatchFixture\Commands\FinishDispatch\FinishDispatchCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch\PrivateDispatchCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\QueueDispatch\QueueDispatchCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReturnDispatchResult\ReturnDispatchResultCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch\RunChildDispatchCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair\RunCommandPairCommand;
use Tests\Fixtures\Modules\DispatchFixture\Middleware\RecordFixtureDispatch;

/**
 * A second test module standing in for another owner of commands: one exported, one private.
 */
final class DispatchFixtureDomain extends Domain implements CommandMiddlewareProvider, CommandProvider
{
    public function description(): string
    {
        return 'A second module outside the domain folder that exercises command ownership and dispatch.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function commands(): array
    {
        return [
            ReadDispatchResultCommand::class,
            PrivateDispatchCommand::class,
            ReturnDispatchResultCommand::class,
            RunChildDispatchCommand::class,
            FinishDispatchCommand::class,
            QueueDispatchCommand::class,
            RunCommandPairCommand::class,
        ];
    }

    public function commandMiddleware(): array
    {
        return [MiddlewareDeclaration::around(RecordFixtureDispatch::class, CommandScope::all())];
    }
}
