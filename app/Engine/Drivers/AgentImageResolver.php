<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\AgentImageSource;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\DriverImageResolver;
use App\Engine\Sessions\Models\AgentSession;

/**
 * Decides the image an agent's start runs on: the provider image alone, unless one running domain offers a checked
 * image for the agent, or the session it resumes is pinned to one.
 */
final readonly class AgentImageResolver
{
    public function __construct(
        private DriverImageResolver $images,
        private Journal $journal,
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
     * The image a running domain gives the start, without building anything; none when the start runs on the provider
     * image. A session whose image Docker no longer holds gets the image a fresh start gets. A pin no source answers for
     * any more is refused, and so are two answers.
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

        if ($session->isDefined() && $pin->filterNot(self::isProviderOnly(...))->isEmpty()) {
            return None::create();
        }

        $pin = $pin->filter($this->images->isCurrent(...));

        $offer = $this->offerFor($actor, $provider, $pin);

        if ($pin->isDefined() && $offer->isEmpty()) {
            throw DriverStartRefused::imageUnavailable();
        }

        return $offer;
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

    /**
     * Whether the receipt is of the provider image alone, with no selection of drivers.
     */
    private static function isProviderOnly(DriverImageData $receipt): bool
    {
        return $receipt->selectionDigest->isEmpty();
    }
}
