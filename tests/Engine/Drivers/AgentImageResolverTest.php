<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\SealPaths;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\AgentImageResolver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Enums\ImageResumeBlock;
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
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentImageResolver::class)]
final class AgentImageResolverTest extends EngineTestCase
{
    private SeenDocker $docker;

    private Actor $agent;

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

    public function test_a_session_on_an_image_without_a_seal_goes_on_with_the_sealed_one_while_it_runs_and_after(): void
    {
        $pinned = $this->unsealed('selection-1');
        $this->recordSession($this->agent, StreamJsonDriver::class, 'session-1', new Some($pinned));
        FirstImageSource::$sealed = DriverImageData::from([...$pinned->toArray(), 'sealDigest' => 'seal-1']);
        $session = AgentSession::query()->option();

        $this->assertSame('seal-1', $this->resolve($session)->sealDigest->get());

        $this->docker->startContainer(new ContainerStart($pinned->imageDigest, new AgentContainer($this->agent->actorId())->name(), ['sleep']));

        $this->assertSame('seal-1', $this->resolve($session)->sealDigest->get());
    }

    public function test_a_session_kept_on_a_sealed_image_goes_on_with_it(): void
    {
        $sealed = $this->selected('selection-1');
        $this->recordSession($this->agent, StreamJsonDriver::class, 'session-1', new Some($sealed));
        FirstImageSource::$offer = $sealed;

        $receipt = $this->resolve(AgentSession::query()->option());

        $this->assertSame('seal-selection-1', $receipt->sealDigest->get());
        $this->assertSame(['/usr/local/bin/journal-hook'], $receipt->sealPaths->get()->restored);
    }

    public function test_a_session_whose_container_stopped_takes_the_image_chosen_now_in_place_of_one_without_a_seal(): void
    {
        $pinned = $this->unsealed('selection-1');
        $this->recordSession($this->agent, StreamJsonDriver::class, 'session-1', new Some($pinned));
        FirstImageSource::$sealed = DriverImageData::from([...$pinned->toArray(), 'sealDigest' => 'seal-1']);
        FirstImageSource::$offer = $this->selected('selection-2');

        $receipt = $this->resolve(AgentSession::query()->option());

        $this->assertSame('seal-selection-2', $receipt->sealDigest->get());
    }

    public function test_a_running_container_whose_image_waits_for_a_yes_gives_way_to_the_image_chosen_now(): void
    {
        $pinned = $this->unsealed('selection-1');
        $this->recordSession($this->agent, StreamJsonDriver::class, 'session-1', new Some($pinned));
        $name = new AgentContainer($this->agent->actorId())->name();
        $this->docker->startContainer(new ContainerStart($pinned->imageDigest, $name, ['sleep']));
        FirstImageSource::$awaitsApproval = true;
        FirstImageSource::$offer = $this->selected('selection-2');

        $receipt = $this->resolve(AgentSession::query()->option());

        $this->assertSame('seal-selection-2', $receipt->sealDigest->get());
    }

    public function test_two_offers_are_refused(): void
    {
        FirstImageSource::$offer = $this->selected('selection-1');
        SecondImageSource::$offer = $this->selected('selection-2');

        $this->assertThrows(fn () => $this->resolve(), DriverStartRefused::class);
    }

    public function test_a_session_without_a_selection_can_take_a_built_image(): void
    {
        $previous = $this->resolve();
        FirstImageSource::$offer = $this->selected('selection-new');

        $this->recordSession($this->agent, StreamJsonDriver::class, 'session-1', new Some($previous));

        $this->assertSame('selection-new', $this->resolve(AgentSession::query()->option())->selectionDigest->get());
    }

    public function test_a_session_uses_the_built_default_when_its_profile_choice_is_cleared(): void
    {
        $default = $this->resolve();
        $previous = $this->selected('selection-old');

        $this->recordSession($this->agent, StreamJsonDriver::class, 'session-1', new Some($previous));

        $this->assertSame($default->imageDigest, $this->resolve(AgentSession::query()->option())->imageDigest);
    }

    public function test_a_session_without_a_profile_image_takes_a_replaced_default_build(): void
    {
        $previous = $this->resolve();
        $original = $this->docker->builtImages[0]->name();

        $this->docker->heldImages['saved-default'] = $previous->imageDigest;
        unset($this->docker->heldImages[$original]);

        $current = $this->resolve();
        $this->recordSession($this->agent, StreamJsonDriver::class, 'session-1', new Some($previous));

        $this->assertNotSame($previous->imageDigest, $current->imageDigest);
        $this->assertSame($current->imageDigest, $this->resolve(AgentSession::query()->option())->imageDigest);
    }

    public function test_a_session_whose_image_docker_lost_is_refused(): void
    {
        $lost = $this->selected('selection-old');

        $this->docker->heldImages = [];

        $this->recordSession($this->agent, StreamJsonDriver::class, 'session-1', new Some($lost));

        FirstImageSource::$offer = $this->selected('selection-new');

        $this->assertThrows(fn () => $this->resolve(AgentSession::query()->option()), DriverStartRefused::class);
    }

    public function test_a_session_with_no_pin_runs_on_the_provider_image_whatever_a_source_offers(): void
    {
        FirstImageSource::$offer = $this->selected('selection-1');

        $this->recordSession($this->agent, StreamJsonDriver::class, 'session-1', None::create());

        $this->assertTrue($this->resolve(AgentSession::query()->option())->selectionDigest->isEmpty());
    }

    public function test_a_resumed_session_waits_for_the_container_to_stop_before_taking_the_new_offer(): void
    {
        FirstImageSource::$keepsPins = true;
        FirstImageSource::$offer = $this->selected('selection-new');

        $previous = $this->selected('selection-old');
        $this->recordSession($this->agent, StreamJsonDriver::class, 'session-1', new Some($previous));

        $name = new AgentContainer($this->agent->actorId())->name();
        $container = $this->docker->startContainer(new ContainerStart('sha256:selection-old', $name, []));

        $this->assertSame('selection-old', $this->resolve(AgentSession::query()->option())->selectionDigest->get());
        $this->assertSame([], $this->docker->removedContainers);

        $this->docker->endContainer($container->name);

        $this->assertSame('selection-new', $this->resolve(AgentSession::query()->option())->selectionDigest->get());
        $this->assertSame('session-1', AgentSession::query()->sole()->provider_session_id);
    }

    public function test_a_session_moves_to_an_image_with_a_later_version_of_its_driver(): void
    {
        FirstImageSource::$keepsPins = true;
        FirstImageSource::$offer = $this->selected('selection-new');
        $previous = $this->selected('selection-old');

        $this->recordSession($this->agent, StreamJsonDriver::class, 'session-1', new Some($previous));

        $this->docker->containerOutputs = ["2.1.9 (Claude Code)\n", "2.1.10 (Claude Code)\n"];

        $receipt = $this->resolve(AgentSession::query()->option());

        $this->assertSame('selection-new', $receipt->selectionDigest->get());
        $this->assertSame(ImageResumeBlock::None, $receipt->resumeBlock);
    }

    public function test_a_session_stays_on_its_old_image_when_the_other_has_an_earlier_version(): void
    {
        FirstImageSource::$keepsPins = true;
        FirstImageSource::$offer = $this->selected('selection-new');
        $previous = $this->selected('selection-old');

        $this->recordSession($this->agent, StreamJsonDriver::class, 'session-1', new Some($previous));

        $this->docker->containerOutputs = ["2.1.1 (Claude Code)\n", "2.1.0 (Claude Code)\n"];

        $receipt = $this->resolve(AgentSession::query()->option());

        $this->assertSame('selection-old', $receipt->selectionDigest->get());
        $this->assertSame(ImageResumeBlock::VersionChanged, $receipt->resumeBlock);
        $this->assertCount(2, $this->docker->startedContainers);
        $this->assertCount(2, $this->docker->removedContainers);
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

        $this->agent = $this->actor();

        FirstImageSource::$offer = null;
        FirstImageSource::$keepsPins = false;
        FirstImageSource::$sealed = null;
        FirstImageSource::$awaitsApproval = false;
        SecondImageSource::$offer = null;

        $this->docker = new SeenDocker();
        $this->docker->output = "2.1.0 (Claude Code)\n";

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

        return $this->app->make(AgentImageResolver::class)->resolve($this->agent, $claude, $session);
    }

    /**
     * A sealed and checked image of a selection of drivers, which Docker holds.
     */
    private function selected(string $selection): DriverImageData
    {
        return DriverImageData::from([
            ...$this->unsealed($selection)->toArray(),
            'sealDigest' => "seal-{$selection}",
            'sealPaths' => new SealPaths(['/usr/local/bin/journal-hook'], [], [])->toArray(),
        ]);
    }

    /**
     * The checked image of a selection as a version without seals kept it.
     */
    private function unsealed(string $selection): DriverImageData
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
