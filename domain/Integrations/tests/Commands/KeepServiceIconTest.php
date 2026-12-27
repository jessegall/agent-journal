<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Integrations\Commands\KeepServiceIcon\KeepServiceIconCommand;
use Domain\Integrations\Dto\FoundIcon;
use Domain\Integrations\Enums\ImageType;
use Domain\Integrations\Events\IntegrationIconNoted;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ServiceIcon;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(KeepServiceIconCommand::class)]
final class KeepServiceIconTest extends EngineTestCase
{
    use SeedsServices;

    public function test_accounts_at_one_host_share_the_icon_and_a_new_one_takes_its_place(): void
    {
        $this->fakeSecrets();

        $first = $this->weatherAccount($this->actor());
        $second = $this->weatherAccount($this->newActor());

        $this->recordEvents();

        foreach ([$first, $second] as $account) {
            $this->keep($account, 'sun');
        }

        $this->assertSame($first->refresh()->image()->get(), $second->refresh()->image()->get());
        $this->assertRaised(IntegrationIconNoted::class);

        $this->keep($first, 'rain');

        $this->assertSame('rain', ServiceIcon::query()->sole()->image());
        $this->assertStringContainsString(ServiceIcon::query()->sole()->id, $first->refresh()->image()->get());
    }

    public function test_a_service_without_an_icon_keeps_ours_and_is_not_looked_up_again_for_a_month(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());

        $this->assertSame(1, IntegrationAccount::query()->awaitingIcon()->count());

        $this->dispatch(new KeepServiceIconCommand($account->id));

        $this->assertTrue($account->refresh()->image()->isEmpty());
        $this->assertSame(0, IntegrationAccount::query()->awaitingIcon()->count());

        $this->travel(32)->days();

        $this->assertSame(1, IntegrationAccount::query()->awaitingIcon()->count());
    }

    /**
     * Keeps the image as the icon of the account's service.
     */
    private function keep(IntegrationAccount $account, string $image): void
    {
        $icon = FoundIcon::ofImage('api.weather.example', ImageType::Png, $image);

        $this->dispatch(new KeepServiceIconCommand($account->id, new Some($icon)));
    }
}
