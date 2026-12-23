<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\AgentImageResolver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\AgentSession;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Engine\Fixtures\FirstImageSource;
use Tests\Engine\Fixtures\ImageSourcesDomain;
use Tests\Engine\Fixtures\SecondImageSource;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(AgentImageResolver::class)]
final class AgentImageResolverTest extends EngineTestCase
{
    private SeenDocker $docker;

    public function test_with_no_source_offering_a_new_start_runs_on_the_provider_image(): void
    {
        $receipt = $this->resolve();

        $this->assertTrue($receipt->selectionDigest->isEmpty());
        $this->assertStringStartsWith('sha256:', $receipt->imageDigest);
    }

    public function test_one_offer_is_the_image_of_the_start(): void
    {
        FirstImageSource::$offer = $this->selected('selection-1');

        $this->assertSame('selection-1', $this->resolve()->selectionDigest->get());
    }

    public function test_two_offers_are_refused(): void
    {
        FirstImageSource::$offer = $this->selected('selection-1');
        SecondImageSource::$offer = $this->selected('selection-2');

        $this->assertThrows(fn () => $this->resolve(), DriverStartRefused::class);
    }

    public function test_a_session_pinned_to_drivers_no_source_offers_for_is_refused(): void
    {
        $this->recordSession($this->actor(), StreamJsonDriver::class, 'session-1', new Some($this->selected('selection-1')));

        $this->assertThrows(fn () => $this->resolve(AgentSession::query()->option()), DriverStartRefused::class);
    }

    public function test_a_session_whose_image_docker_lost_gets_the_image_of_a_fresh_start(): void
    {
        $lost = $this->selected('selection-old');

        $this->docker->heldImages = [];

        $this->recordSession($this->actor(), StreamJsonDriver::class, 'session-1', new Some($lost));

        $this->assertTrue($this->resolve(AgentSession::query()->option())->selectionDigest->isEmpty());

        FirstImageSource::$keepsPins = true;
        FirstImageSource::$offer = $this->selected('selection-new');

        $this->docker->heldImages = [];

        $this->assertSame('selection-new', $this->resolve(AgentSession::query()->option())->selectionDigest->get());
    }

    public function test_a_session_with_no_pin_runs_on_the_provider_image_whatever_a_source_offers(): void
    {
        FirstImageSource::$offer = $this->selected('selection-1');

        $this->recordSession($this->actor(), StreamJsonDriver::class, 'session-1', None::create());

        $this->assertTrue($this->resolve(AgentSession::query()->option())->selectionDigest->isEmpty());
    }

    public function test_a_resumed_session_keeps_its_image_while_a_fresh_one_gets_the_new_offer(): void
    {
        FirstImageSource::$keepsPins = true;
        FirstImageSource::$offer = $this->selected('selection-new');

        $this->recordSession($this->actor(), StreamJsonDriver::class, 'session-1', new Some($this->selected('selection-old')));

        $this->assertSame('selection-old', $this->resolve(AgentSession::query()->option())->selectionDigest->get());
        $this->assertSame('selection-new', $this->resolve()->selectionDigest->get());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ImageSourcesDomain::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        FirstImageSource::$offer = null;
        FirstImageSource::$keepsPins = false;
        SecondImageSource::$offer = null;

        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
    }

    /**
     * The image a start of the agent on Claude runs on, resuming the session.
     *
     * @param  Option<AgentSession>  $session
     * @return DriverImageData
     */
    private function resolve(Option $session = new None()): DriverImageData
    {
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        return $this->app->make(AgentImageResolver::class)->resolve($this->actor(), $claude, $session);
    }

    /**
     * A checked image of a selection of drivers, which Docker holds.
     */
    private function selected(string $selection): DriverImageData
    {
        $machine = $this->docker->imageMachine();

        $this->docker->heldImages[$selection] = "sha256:{$selection}";

        return DriverImageData::from([
            'selectionDigest' => $selection,
            'providerDigest' => 'provider-1',
            'machine' => $machine->id,
            'platform' => $machine->platform(),
            'imageDigest' => "sha256:{$selection}",
            'proofDigest' => 'proof',
            'commands' => ['rg'],
        ]);
    }
}
