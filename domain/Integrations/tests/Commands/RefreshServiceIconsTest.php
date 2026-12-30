<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Bus\CommandBus;
use Domain\Integrations\Commands\KeepProviderIcon\KeepProviderIconCommand;
use Domain\Integrations\Commands\RefreshServiceIcons\RefreshServiceIconsCommand;
use Domain\Integrations\Models\ServiceIcon;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RefreshServiceIconsCommand::class)]
final class RefreshServiceIconsTest extends EngineTestCase
{
    public function test_a_press_has_each_icon_looked_for_again(): void
    {
        $commands = $this->app->make(CommandBus::class);

        $commands->dispatch(new KeepProviderIconCommand('github.com'));

        $commands->dispatch(new RefreshServiceIconsCommand());

        $this->assertFalse(ServiceIcon::query()->settledFor(['github.com'])->exists());
    }
}
