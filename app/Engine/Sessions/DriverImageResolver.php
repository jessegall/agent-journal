<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Docker\Dto\ImageMachine;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Domains\ConnectionLock;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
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
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use App\Engine\Sessions\Models\DriverImage;
use App\Engine\Sessions\Resources\DriverImageResource;
use App\Engine\Settings\Contracts\InstallationId;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use Override;

/**
 * The built images agents run on, reused by their logical key: an image already published and still holding its bytes
 * is held and given back, and any other is reserved, built, checked and published once, under one lock per key.
 */
#[Scoped]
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
     * How long a start holds the image it was given.
     */
    private const int HOLD_MINUTES_LIMIT = 15;

    public function __construct(
        private DockerService $docker,
        private CommandBus $commands,
        private ConnectionInterface $database,
        private InstallationId $installation,
        private ProviderImageDescriber $describer,
        private QueueingDispatcher $jobs,
        private PreviousImageKeys $previous,
    ) {}

    /**
     * The resolver of the images the describer describes, such as those of a release that is tried first.
     */
    public function describedBy(ProviderImageDescriber $describer): self
    {
        return clone ($this, ['describer' => $describer]);
    }

    /**
     * The provider's agent image, built once and then reused by its key; the image of the version before while that one
     * is kept in its place.
     *
     * @param  AccountProvider  $provider
     * @param  Option<Closure(string...): void>  $receive
     * @return SourceImage
     */
    #[Override]
    public function providerImage(AccountProvider $provider, Option $receive = new None()): SourceImage
    {
        return $this->obtainFor($provider, $this->definitionInUse($provider), $receive);
    }

    /**
     * The provider's own agent image, built when it is missing, also while an earlier one stands in for it.
     */
    public function renewProviderImage(AccountProvider $provider): SourceImage
    {
        $image = $this->obtainFor($provider, $this->describer->definition($provider), new None());

        $this->previous->forget($provider->key());

        return $image;
    }

    /**
     * The key of the provider's own agent image as it would be built now.
     */
    public function ownKeyOf(AccountProvider $provider): string
    {
        return $this->describer->definition($provider)->key;
    }

    /**
     * Whether the provider's own agent image is built, not only one that stands in for it.
     */
    public function hasOwnImage(AccountProvider $provider): bool
    {
        $change = $this->wantedChangeOf($this->describer->definition($provider), $this->docker->imageMachine());

        return $this->verifiedWinner($change)->isDefined();
    }

    /**
     * The image of the definition of the provider, obtained within the time a build may take.
     *
     * @param  AccountProvider  $provider
     * @param  ImageDefinition  $definition
     * @param  Option<Closure(string...): void>  $receive
     * @return SourceImage
     */
    private function obtainFor(AccountProvider $provider, ImageDefinition $definition, Option $receive): SourceImage
    {
        $deadline = CarbonImmutable::now()->addSeconds(self::BUILD_SECONDS_LIMIT);

        return $this->obtain(
            $definition,
            $deadline,
            fn () => $this->describer->prepare($provider, $definition),
            $receive->getOrElse(self::discard(...)),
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
        $definition = $this->definitionInUse($provider);
        $winner = $this->verifiedWinner($this->wantedChangeOf($definition, $this->docker->imageMachine()));

        return $winner->map(self::sourceOf($definition, ?));
    }

    /**
     * The definition of the image the provider starts on: its own, or that of the earlier image kept in its place,
     * while Docker still holds it.
     */
    private function definitionInUse(AccountProvider $provider): ImageDefinition
    {
        $definition = $this->describer->definition($provider);

        foreach ($this->previous->of($provider->key(), $definition->key) as $key) {
            $earlier = ImageDefinition::of($key, $definition->name, '/', [], $definition->recipe);
            $change = $this->wantedChangeOf($earlier, $this->docker->imageMachine());

            if ($this->verifiedWinner($change)->isDefined()) {
                return $earlier;
            }
        }

        return $definition;
    }

    /**
     * The image of the definition: the published one of its key, held, while Docker still holds its bytes; else built under
     * a private tag reserved first, its sources checked before and after the build, then published and held. Refused at
     * once while another worker builds it; when that worker dies, the next one that asks builds it anew.
     *
     * @param  ImageDefinition  $definition
     * @param  CarbonImmutable  $deadline
     * @param  Closure(): void  $prepare  puts the build's files into its folder, when it is built
     * @param  Closure(string...): void  $receive  takes what the build printed
     * @return SourceImage
     *
     * @throws ImageBuildFailed
     * @throws DriverImagePreparing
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

        $lock = $this->lockOf($wanted);

        // Whoever asks comes back once the other build is done, so no worker is held meanwhile.
        if (! $lock->tryAcquire()) {
            throw DriverImagePreparing::refusal();
        }

        try {
            return $this->build($definition, $machine, $deadline, $prepare, $receive);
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
        $lock = $this->lockOf($change);

        if (! $lock->tryAcquire()) {
            return;
        }

        try {
            if (! $isNeeded()) {
                $this->removeTag($change);
            }
        } finally {
            $lock->release();
        }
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
     * The image of the definition, built unless another worker published it a moment ago. This worker alone builds it.
     *
     * @param  ImageDefinition  $definition
     * @param  ImageMachine  $machine
     * @param  CarbonImmutable  $deadline
     * @param  Closure  $prepare
     * @param  Closure  $receive
     * @return SourceImage
     *
     * @throws ImageBuildFailed
     */
    private function build(
        ImageDefinition $definition,
        ImageMachine $machine,
        CarbonImmutable $deadline,
        Closure $prepare,
        Closure $receive,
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
     * What keeps the change's key to one worker, for as long as its connection to the database lives.
     */
    private function lockOf(ImageChange $change): ConnectionLock
    {
        return ConnectionLock::named($this->database, self::lockNameOf($change));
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
