<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\AgentImageSource;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Enums\ImageResumeBlock;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Drivers\Exceptions\ImageAwaitsApproval;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\DriverImageResolver;
use App\Engine\Sessions\Models\AgentSession;
use Illuminate\Container\Attributes\Scoped;

/**
 * Chooses the image for an agent's next container while keeping the saved conversation resumable.
 */
#[Scoped]
final readonly class AgentImageResolver
{
    public function __construct(
        private DriverImageResolver $images,
        private Journal $journal,
        private DockerService $docker,
        private DriverImageVersion $versions,
    ) {}

    /**
     * The receipt of the image the start runs on: the one a running domain gives it, or the provider image, built when it
     * is not yet.
     *
     * @param  Actor  $actor
     * @param  AccountProvider  $provider
     * @param  Option<AgentSession>  $session  the session the start resumes
     * @return DriverImageData
     *
     * @throws DriverStartRefused
     */
    public function resolve(Actor $actor, AccountProvider $provider, Option $session = new None()): DriverImageData
    {
        foreach ($this->sourceImageFor($actor, $provider, $session) as $image) {
            return $image;
        }

        return $this->images->providerReceipt($provider);
    }

    /**
     * The image that can start now, without building anything. A saved session checks its current choice only when the
     * old container has stopped, and keeps its receipt until another image can resume it.
     *
     * @param  Actor  $actor
     * @param  AccountProvider  $provider
     * @param  Option<AgentSession>  $session  the session the start resumes
     * @return Option<DriverImageData>
     *
     * @throws DriverStartRefused
     */
    public function sourceImageFor(Actor $actor, AccountProvider $provider, Option $session = new None()): Option
    {
        $pin = $session->flatMap(self::pinOf(...));

        if ($pin->isDefined()) {
            return new Some($this->imageForSession($actor, $provider, $pin->get()));
        }

        if ($session->isDefined()) {
            return new None();
        }

        return $this->offerFor($actor, $provider);
    }

    /**
     * Keeps a running container's image. On a replacement, requires both images to report the same driver version.
     * An image without a seal gets one while its container runs, and is otherwise replaced by the image chosen now.
     */
    private function imageForSession(
        Actor $actor,
        AccountProvider $provider,
        DriverImageData $previous,
    ): DriverImageData {
        $name = new AgentContainer($actor->actorId())->name();
        $running = $this->docker->inspectNamed($name)->filter(self::isRunning(...));

        if ($running->isDefined()) {
            foreach ($this->keptImageOf($provider, $previous) as $kept) {
                return $kept;
            }
        }

        if (! $previous->lacksSeal()) {
            $this->images->assertCurrent($previous);
        }

        $available = $this->offerFor($actor, $provider, new Some($previous));

        if ($available->isEmpty()) {
            $available = $this->images->preparedProviderReceipt($provider);
        }

        foreach ($available as $candidate) {
            if ($previous->hasSameImageAs($candidate) || $previous->lacksSeal()) {
                return $this->sealedImageOf($provider, $candidate);
            }

            $reason = $this->versions->resumeBlock($provider, $previous, $candidate);

            if ($reason->is(ImageResumeBlock::None)) {
                return $candidate;
            }

            return $previous->withResumeBlock($reason);
        }

        return $this->sealedImageOf($provider, $previous);
    }

    /**
     * The image a running container keeps, with its seal; none while it may not run without a yes, as the container
     * then counts as stopped.
     *
     * @param  AccountProvider  $provider
     * @param  DriverImageData  $previous
     * @return Option<DriverImageData>
     */
    private function keptImageOf(AccountProvider $provider, DriverImageData $previous): Option
    {
        try {
            $kept = $this->sealedImageOf($provider, $previous);
        } catch (ImageAwaitsApproval) {
            return new None();
        }

        $this->images->assertCurrent($kept);

        return new Some($kept);
    }

    /**
     * The image as it is with its seal; as it was when it needs none or no source has one for it.
     */
    private function sealedImageOf(AccountProvider $provider, DriverImageData $image): DriverImageData
    {
        if (! $image->lacksSeal()) {
            return $image;
        }

        foreach ($this->sources() as $source) {
            foreach ($source->sealedImageOf($provider, $image) as $sealed) {
                return $sealed;
            }
        }

        return $image;
    }

    /**
     * Whether Docker still has a running container for this agent.
     */
    private static function isRunning(ContainerInspection $container): bool
    {
        return $container->isRunning();
    }

    /**
     * The image a running domain gives the start; none when no domain gives one, and refused when two do.
     *
     * @param  Actor  $actor
     * @param  AccountProvider  $provider
     * @param  Option<DriverImageData>  $pin
     * @return Option<DriverImageData>
     *
     * @throws DriverStartRefused
     */
    private function offerFor(Actor $actor, AccountProvider $provider, Option $pin = new None()): Option
    {
        $offers = [];

        foreach ($this->sources() as $source) {
            foreach ($source->imageFor($actor, $provider, $pin) as $offer) {
                $offers[] = $offer;
            }
        }

        if (count($offers) > 1) {
            throw DriverStartRefused::ambiguousImage();
        }

        return Option::fromValue(array_first($offers));
    }

    /**
     * Of the image digests, those a running domain still needs kept.
     *
     * @param  list<string>  $digests
     * @return list<string>
     */
    public function protectedImages(array $digests): array
    {
        $protected = [];

        foreach ($this->sources() as $source) {
            $protected = [...$protected, ...$source->protectedImages($digests)];
        }

        return $protected;
    }

    /**
     * Of the names of built images, those a running domain made builds of and does not have any more.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public function forgottenImages(array $names): array
    {
        $forgotten = [];

        foreach ($this->sources() as $source) {
            $forgotten = [...$forgotten, ...$source->forgottenImages($names)];
        }

        return $forgotten;
    }

    /**
     * The image sources of every running domain.
     *
     * @return list<AgentImageSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(AgentImageSource::class)->make();
    }

    /**
     * The image the session ran on.
     *
     * @param  AgentSession  $session
     * @return Option<DriverImageData>
     */
    private static function pinOf(AgentSession $session): Option
    {
        return $session->driver_image;
    }
}
