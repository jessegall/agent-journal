<?php

declare(strict_types=1);

namespace Tests\Commands\Sharing;

use App\Bus\Contracts\CommandBus;
use App\Sharing\Commands\SetDefaultShareGateway\SetDefaultShareGatewayCommand;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Support\ShareGatewayRegistry;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Sharing\FakeShareGateway;

/**
 * The default moves to a ready revision and away from every other; setting the default that already is changes
 * nothing.
 */
#[TestsCommand(SetDefaultShareGatewayCommand::class)]
final class SetDefaultShareGatewayTest extends SharingTestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(ShareGatewayRegistry::class)->register(FakeShareGateway::KEY, FakeShareGateway::class);
        $this->journal->owner();
    }

    public function test_the_default_moves_and_setting_it_again_changes_nothing(): void
    {
        $previous = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $selected = $this->journal->gatewayRevision(FakeShareGateway::settings());

        $this->setDefault($previous->id);
        $this->setDefault($selected->id);
        $this->setDefault($selected->id);

        $this->assertSame([false, true], [$previous->refresh()->is_default, $selected->refresh()->is_default]);
        $this->assertSame(1, ShareGatewayConfiguration::query()->where('is_default', true)->count());
    }

    private function setDefault(string $configurationId): void
    {
        $this->app->forgetScopedInstances();
        $this->journal->actAsUserId($this->journal->ownerUser()->id);
        $this->app->make(CommandBus::class)->run(new SetDefaultShareGatewayCommand($configurationId));
    }
}
