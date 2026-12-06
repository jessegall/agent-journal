<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Bus\CommandScope;
use App\Bus\Contracts\CommandMiddlewareProvider;
use App\Bus\Contracts\CommandProvider;
use App\Bus\MiddlewareDeclaration;
use App\Domains\Domain;
use Tests\Fixtures\Modules\DispatchFixture\CommandMiddleware\RecordFixtureDispatch;
use Tests\Fixtures\Modules\DispatchFixture\Commands\FinishDispatch\FinishDispatchCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch\PrivateDispatchCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\QueueDispatch\QueueDispatchCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReturnDispatchResult\ReturnDispatchResultCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch\RunChildDispatchCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair\RunCommandPairCommand;
use Tests\Fixtures\Modules\DispatchFixture\Policies\DispatchFixturePolicy;

/**
 * A second test module standing in for another owner of commands: one exported, one private.
 */
final class DispatchFixtureDomain extends Domain implements CommandMiddlewareProvider, CommandProvider, PolicyProvider
{
    public function description(): string
    {
        return 'A second module outside the domain folder that exercises command ownership and dispatch.';
    }

    public function requires(): array
    {
        return [];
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

    public function policies(): array
    {
        return [new PolicyDefinition(DispatchFixturePolicy::class, [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Delete])];
    }
}
