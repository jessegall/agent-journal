<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\AgentImageResolver;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Drivers\Exceptions\ProgramStartRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Engine\Fixtures\FirstImageSource;
use Tests\Engine\Fixtures\ImageSourcesDomain;
use Tests\Engine\Fixtures\SecondImageSource;

#[EngineTest(AgentImageResolver::class)]
final class AgentImageResolverTest extends EngineTestCase
{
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

        $this->assertThrows(fn () => $this->resolve(), ProgramStartRefused::class);
    }

    public function test_a_session_pinned_to_programs_no_source_offers_for_is_refused(): void
    {
        $this->recordSession($this->actor(), StreamJsonDriver::class, 'session-1', new Some($this->selected('selection-1')));

        $this->assertThrows(fn () => $this->resolve(AgentSession::query()->option()), ProgramStartRefused::class);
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
        return [
            ImageSourcesDomain::class,
        ];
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

        $this->app->instance(DockerService::class, new SeenDocker());
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
    }

    /**
     * The image a start of the agent on Claude runs on, resuming the session.
     *
     * @param  Option<AgentSession>  $session
     * @return ProgramImageData
     */
    private function resolve(Option $session = new None()): ProgramImageData
    {
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        return $this->app->make(AgentImageResolver::class)->resolve($this->actor(), $claude, $session);
    }

    /**
     * A checked image of a selection of programs.
     */
    private function selected(string $selection): ProgramImageData
    {
        return ProgramImageData::from([
            'selectionDigest' => $selection,
            'providerDigest' => 'provider-1',
            'machine' => '00000000-0000-4000-8000-000000000001',
            'platform' => 'linux/arm64',
            'imageDigest' => "sha256:{$selection}",
            'proofDigest' => 'proof',
            'programs' => [
                'rg',
            ],
        ]);
    }
}
