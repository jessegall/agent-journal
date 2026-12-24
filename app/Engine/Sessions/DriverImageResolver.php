<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Docker\Dto\ImageMachine;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordDriverImage\RecordDriverImageCommand;
use App\Engine\Sessions\Dto\Builders\ImageChangeBuilding;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Dto\ImageDefinition;
use App\Engine\Sessions\Dto\SourceImage;
use App\Engine\Sessions\Enums\ImageOperation;
use App\Engine\Sessions\Exceptions\DriverImageInterrupted;
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use App\Engine\Sessions\Models\DriverImage;
use App\Engine\Sessions\Resources\DriverImageResource;
use App\Engine\Settings\Contracts\InstallationId;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\Lock;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Str;
use Override;

/**
 * The built images agents run on, reused by their logical key: an image already published and still holding its bytes
 * is held and given back, and any other is reserved, built, checked and published once, under one lock per key.
 */
final readonly class DriverImageResolver implements Contracts\DriverImageResolver
{
    /**
     * What Docker holds every built image under, each with a tag of its own.
     */
    public const string REPOSITORY = 'journal-image';

    /**
     * The longest a provider image may take to build, downloads included.
     */
    private const int BUILD_SECONDS_LIMIT = 1800;

    /**
     * How long a lock of a key outlasts the work it guards.
     */
    private const int LOCK_MARGIN_SECONDS = 60;

    /**
     * How long a start holds the image it was given.
     */
    private const int HOLD_MINUTES_LIMIT = 15;

    public function __construct(
        private DockerService $docker,
        private CommandBus $commands,
        private CacheManager $cache,
        private InstallationId $installation,
        private ProviderImageDescriber $describer,
        private QueueingDispatcher $jobs,
    ) {}

    /**
     * The resolver of the images the describer describes, such as those of a release that is tried first.
     */
    public function describedBy(ProviderImageDescriber $describer): self
    {
        return clone ($this, ['describer' => $describer]);
    }

    /**
     * The provider's agent image, built once and then reused by its key.
     */
    #[Override]
    public function providerImage(AccountProvider $provider): SourceImage
    {
        $definition = $this->describer->definition($provider);
        $deadline = CarbonImmutable::now()->addSeconds(self::BUILD_SECONDS_LIMIT);

        return $this->obtain(
            $definition,
            $deadline,
            fn () => $this->describer->prepare($provider, $definition),
            self::discard(...),
        );
    }

    /**
     * The receipt of the provider's agent image alone, with no selection and no proof of checks.
     */
    public function providerReceipt(AccountProvider $provider): DriverImageData
    {
        $image = $this->providerImage($provider);

        return $this->receiptOf($image);
    }

    /**
     * The current provider receipt if it has been built, with a build requested if it is missing.
     *
     * @param  AccountProvider  $provider
     * @return Option<DriverImageData>
     */
    public function preparedProviderReceipt(AccountProvider $provider): Option
    {
        $existing = $this->existingProviderImage($provider);

        if ($existing->isEmpty()) {
            $this->jobs->dispatch(new PrepareProviderImage($provider->key()));
        }

        return $existing->map($this->receiptOf(...));
    }

    /**
     * The receipt of the provider's image on this machine.
     */
    private function receiptOf(SourceImage $image): DriverImageData
    {
        $machine = $this->docker->imageMachine();

        return DriverImageData::from([
            'providerDigest' => $image->key,
            'machine' => $machine->id,
            'platform' => $machine->platform(),
            'imageDigest' => $image->digest,
        ]);
    }

    /**
     * The provider's agent image when it is published and Docker still holds its bytes; none when it would have to be
     * built first. Nothing is held.
     *
     * @param  AccountProvider  $provider
     * @return Option<SourceImage>
     */
    #[Override]
    public function existingProviderImage(AccountProvider $provider): Option
    {
        $definition = $this->describer->definition($provider);
        $winner = $this->verifiedWinner($this->wantedChangeOf($definition, $this->docker->imageMachine()));

        return $winner->map(self::sourceOf($definition, ?));
    }

    /**
     * The image of the definition: the published one of its key, held, while Docker still holds its bytes, without waiting for
     * a lock a lost worker left; else built under a private tag reserved first, its sources checked before and after the
     * build, then published and held. Losing the key's lock before the end publishes nothing.
     *
     * @param  ImageDefinition  $definition
     * @param  CarbonImmutable  $deadline
     * @param  Closure(): void  $prepare  puts the build's files into its folder, when it is built
     * @param  Closure(string): void  $receive  takes what the build printed
     * @return SourceImage
     *
     * @throws ImageBuildFailed
     * @throws DriverImageInterrupted
     */
    #[Override]
    public function obtain(
        ImageDefinition $definition,
        CarbonImmutable $deadline,
        Closure $prepare,
        Closure $receive,
    ): SourceImage {
        $machine = $this->docker->imageMachine();
        $wanted = $this->wantedChangeOf($definition, $machine);

        foreach ($this->verifiedWinner($wanted) as $winner) {
            return $this->held($definition, $winner);
        }

        $lock = $this->heldKeyLock($wanted, $deadline);

        try {
            return $this->obtainHeld(
                $definition,
                $machine,
                $deadline,
                $prepare,
                $receive,
                $lock,
            );
        } finally {
            $lock->release();
        }
    }

    /**
     * What Docker reports of the image; none when Docker holds no image of that reference.
     *
     * @param  string  $reference
     * @return Option<ImageInspection>
     */
    #[Override]
    public function inspect(string $reference): Option
    {
        return $this->docker->inspectImage($reference);
    }

    /**
     * Refuses a start on a receipt whose image Docker no longer holds, or that was made on another machine or platform.
     *
     * @param  DriverImageData  $receipt
     *
     * @throws DriverStartRefused
     */
    public function assertCurrent(DriverImageData $receipt): void
    {
        if (! $this->isCurrent($receipt)) {
            throw DriverStartRefused::imageUnavailable();
        }
    }

    /**
     * Whether Docker still holds the image of the receipt and it was made on this machine and platform.
     */
    public function isCurrent(DriverImageData $receipt): bool
    {
        $machine = $this->docker->imageMachine();
        $image = $this->docker->inspectImage($receipt->imageDigest);
        $isSameMachine = $receipt->machine === $machine->id && $receipt->platform === $machine->platform();

        return $isSameMachine && $image->isDefined();
    }

    /**
     * Removes the tag of the image from Docker, unless another process works on its key now or it turns out to be needed
     * once nobody can. The removal is recorded only when Docker holds the tag no more.
     *
     * @param  DriverImageResource  $image
     * @param  Closure(): bool  $isNeeded
     * @return void
     */
    public function removeUnless(DriverImageResource $image, Closure $isNeeded): void
    {
        $change = ImageChange::removalOf($image);
        $lock = $this->keyLock($change, self::LOCK_MARGIN_SECONDS);

        $lock->get(function () use ($change, $isNeeded): void {
            if (! $isNeeded()) {
                $this->removeTag($change);
            }
        });
    }

    /**
     * Removes the tag from Docker and records it, once Docker holds the tag no more.
     */
    private function removeTag(ImageChange $change): void
    {
        $tag = $change->tag->get();

        $this->docker->removeImageTag($tag);

        if ($this->docker->inspectImage($tag)->isEmpty()) {
            $this->commands->dispatch(new RecordDriverImageCommand($change));
        }
    }

    /**
     * The image of the definition while the key's lock is held.
     *
     * @param  ImageDefinition  $definition
     * @param  ImageMachine  $machine
     * @param  CarbonImmutable  $deadline
     * @param  Closure  $prepare
     * @param  Closure  $receive
     * @param  Lock  $lock
     * @return SourceImage
     *
     * @throws ImageBuildFailed
     * @throws DriverImageInterrupted
     */
    private function obtainHeld(
        ImageDefinition $definition,
        ImageMachine $machine,
        CarbonImmutable $deadline,
        Closure $prepare,
        Closure $receive,
        Lock $lock,
    ): SourceImage {
        $wanted = $this->wantedChangeOf($definition, $machine);

        foreach ($this->verifiedWinner($wanted) as $winner) {
            return $this->held($definition, $winner);
        }

        $reservationOwner = Str::random(48);
        $name = self::REPOSITORY.':'.substr($definition->key, 0, 16).'-'.strtolower((string) Str::ulid());
        $ownerHash = hash('sha256', $reservationOwner);

        $reservationChange = $this->changeTo($definition, $machine, ImageOperation::Reserve, $deadline)
            ->ownerHash($ownerHash)
            ->tag($name)
            ->build();

        $this->commands->dispatch(new RecordDriverImageCommand($reservationChange));

        $prepare();

        $this->assertSources($definition);

        $this->docker->buildWithOutput(new DockerImage($name, $definition->recipe->dockerfile()), $deadline, $receive);

        $this->assertSources($definition);

        $built = $this->docker->inspectImage($name)->getOrThrow(ImageBuildFailed::unfinished($name));

        if (! $lock->isOwnedByCurrentProcess()) {
            throw DriverImageInterrupted::lockLost($definition->key);
        }

        $publicationChange = $this->changeTo($definition, $machine, ImageOperation::Publish, $deadline)
            ->ownerHash($ownerHash)
            ->imageDigest($built->id)
            ->tag($name)
            ->build();

        $this->commands->dispatch(new RecordDriverImageCommand($publicationChange));

        return $this->verifiedWinner($wanted)
            ->map($this->held($definition, ?))
            ->getOrThrow(ImageBuildFailed::unfinished($name));
    }

    /**
     * The image published for the change's key, when Docker still holds the bytes it was published with; one whose tag
     * now points at other bytes, or at nothing, is retired.
     *
     * @param  ImageChange  $change
     * @return Option<DriverImage>
     */
    private function verifiedWinner(ImageChange $change): Option
    {
        foreach (DriverImage::query()->winnerFor($change)->option() as $winner) {
            $inspected = $this->docker->inspectImage($winner->private_tag)->map(self::idOf(...));

            if ($inspected->isDefined() && $winner->image_digest->select($inspected->get())->isDefined()) {
                return new Some($winner);
            }

            $this->commands->dispatch(new RecordDriverImageCommand(ImageChange::retirementOf($winner->asResource())));
        }

        return None::create();
    }

    /**
     * The winner as a part, held for a start.
     */
    private function held(ImageDefinition $definition, DriverImage $winner): SourceImage
    {
        $expiresAt = CarbonImmutable::now()->addMinutes(self::HOLD_MINUTES_LIMIT);
        $useKey = 'start:'.strtolower((string) Str::ulid());

        $change = ImageChange::holdOf($winner->asResource(), $definition->name, $useKey, $expiresAt);

        $this->commands->dispatch(new RecordDriverImageCommand($change));

        return self::sourceOf($definition, $winner);
    }

    /**
     * The published image of the definition as a source, named by the id Docker gave it.
     */
    private static function sourceOf(ImageDefinition $definition, DriverImage $winner): SourceImage
    {
        return SourceImage::held($definition->key, $definition->folder, $winner->image_digest->get());
    }

    /**
     * Refuses a build whose parts Docker no longer holds with the bytes they were checked with.
     *
     * @param  ImageDefinition  $definition
     *
     * @throws ImageBuildFailed
     */
    private function assertSources(ImageDefinition $definition): void
    {
        foreach ($definition->sources as $source) {
            if (! $this->holdsSource($source)) {
                throw ImageBuildFailed::unfinished($source->reference);
            }
        }
    }

    /**
     * Whether Docker holds the part with the bytes it was checked with.
     */
    private function holdsSource(SourceImage $source): bool
    {
        return $this->docker->inspectImage($source->reference)
            ->map(self::idOf(...))
            ->select($source->digest)
            ->isDefined();
    }

    /**
     * The id Docker gave an image.
     */
    private static function idOf(ImageInspection $image): string
    {
        return $image->id;
    }

    /**
     * The builder of a change to the definition's image on this installation and machine.
     *
     * @param  ImageDefinition  $definition
     * @param  ImageMachine  $machine
     * @param  ImageOperation  $operation
     * @param  CarbonImmutable  $expiresAt
     * @return ImageChangeBuilding
     */
    private function changeTo(
        ImageDefinition $definition,
        ImageMachine $machine,
        ImageOperation $operation,
        CarbonImmutable $expiresAt,
    ): ImageChangeBuilding {
        return ImageChange::builder()
            ->operation($operation)
            ->installation($this->installation->value())
            ->machine($machine->id)
            ->platform($machine->platform())
            ->key($definition->key)
            ->name($definition->name)
            ->generation(1)
            ->expiresAt($expiresAt);
    }

    /**
     * The change that only names the definition's key, to find the image published for it.
     */
    private function wantedChangeOf(ImageDefinition $definition, ImageMachine $machine): ImageChange
    {
        return $this->changeTo($definition, $machine, ImageOperation::Hold, CarbonImmutable::now())->build();
    }

    /**
     * The lock of the change's key once this process holds it, which lasts until just after the deadline.
     */
    private function heldKeyLock(ImageChange $change, CarbonImmutable $deadline): Lock
    {
        $seconds = max(1, (int) CarbonImmutable::now()->diffInSeconds($deadline)) + self::LOCK_MARGIN_SECONDS;
        $lock = $this->keyLock($change, $seconds);

        $lock->block($seconds);

        return $lock;
    }

    /**
     * The lock of the change's key, one that can say whether this process still holds it.
     */
    private function keyLock(ImageChange $change, int $seconds): Lock
    {
        $name = self::lockNameOf($change);
        $lock = $this->cache->lock($name, $seconds);

        if ($lock instanceof Lock) {
            return $lock;
        }

        throw DriverImageInterrupted::lockUnverifiable($name);
    }

    /**
     * The name of the lock of the change's key on its installation, machine and platform.
     */
    private static function lockNameOf(ImageChange $change): string
    {
        return "driver-image:{$change->installation}:{$change->machine}:{$change->platform}:{$change->key}";
    }

    /**
     * Drops what a build printed, for a build nobody reads the output of.
     */
    private static function discard(): void {}
}
