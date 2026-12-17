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
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Drivers\Exceptions\ProgramStartRefused;
use App\Engine\Sessions\Commands\RecordProgramImage\RecordProgramImageCommand;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Dto\ImageDefinition;
use App\Engine\Sessions\Dto\SourceImage;
use App\Engine\Sessions\Enums\ImageOperation;
use App\Engine\Sessions\Exceptions\ProgramImageInterrupted;
use App\Engine\Sessions\Models\ProgramImage;
use App\Engine\Settings\Contracts\InstallationId;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\Lock;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The built images agents run on, reused by their logical key: an image already published and still holding its bytes
 * is held and given back, and any other is reserved, built, checked and published once, under one lock per key.
 */
final readonly class ProgramImageStore
{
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
    ) {}

    /**
     * The provider's agent image, built once and then reused by its key.
     */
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
    public function providerReceipt(AccountProvider $provider): ProgramImageData
    {
        $image = $this->providerImage($provider);
        $machine = $this->docker->imageMachine();

        return ProgramImageData::from([
            'selectionDigest' => '',
            'providerDigest' => $image->key,
            'machine' => $machine->id,
            'platform' => $machine->platform(),
            'imageDigest' => $image->digest,
            'proofDigest' => '',
            'programs' => [],
        ]);
    }

    /**
     * The provider's agent image when it is published and Docker still holds its bytes; none when it would have to be
     * built first. Nothing is held.
     *
     * @param  AccountProvider  $provider
     * @return Option<SourceImage>
     */
    public function existingProviderImage(AccountProvider $provider): Option
    {
        $definition = $this->describer->definition($provider);
        $winner = $this->verifiedWinner($this->wantedChangeOf($definition, $this->docker->imageMachine()));

        return $winner->map(
            static fn (ProgramImage $published): SourceImage => self::sourceOf($definition, $published),
        );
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
     * @throws ProgramImageInterrupted
     */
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

        $seconds = max(1, (int) CarbonImmutable::now()->diffInSeconds($deadline)) + self::LOCK_MARGIN_SECONDS;
        $lock = $this->keyLock($wanted, $seconds);

        $lock->block($seconds);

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
    public function inspect(string $reference): Option
    {
        return $this->docker->inspectImage($reference);
    }

    /**
     * Refuses a start on a receipt whose image Docker no longer holds, or that was made on another machine or platform.
     *
     * @param  ProgramImageData  $receipt
     *
     * @throws ProgramStartRefused
     */
    public function assertCurrent(ProgramImageData $receipt): void
    {
        $machine = $this->docker->imageMachine();
        $image = $this->docker->inspectImage($receipt->imageDigest);
        $isSameMachine = $receipt->machine === $machine->id && $receipt->platform === $machine->platform();
        $isCurrent = $isSameMachine && $image->isDefined();

        if (! $isCurrent) {
            throw ProgramStartRefused::imageUnavailable();
        }
    }

    /**
     * Removes the tag of the image from Docker, unless another process works on its key now or it turns out to be needed
     * once nobody can. The removal is recorded only when Docker holds the tag no more.
     *
     * @param  ProgramImage  $image
     * @param  Closure(): bool  $isNeeded
     * @return void
     */
    public function removeUnless(ProgramImage $image, Closure $isNeeded): void
    {
        $change = ImageChange::removalOf($image);
        $lock = $this->keyLock($change, self::LOCK_MARGIN_SECONDS);

        $lock->get(function () use ($change, $isNeeded): void {
            if ($isNeeded()) {
                return;
            }

            $this->docker->removeImageTag($change->tag);

            if ($this->docker->inspectImage($change->tag)->isEmpty()) {
                $this->commands->dispatch(new RecordProgramImageCommand($change));
            }
        });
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
     * @throws ProgramImageInterrupted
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

        $secret = Str::random(48);
        $name = 'journal-image:'.substr($definition->key, 0, 16).'-'.strtolower((string) Str::ulid());
        $ownerHash = hash('sha256', $secret);
        $reserve = ImageOperation::Reserve;
        $noDigest = None::create();
        $reservationChange = $this->changeOf($definition, $machine, $reserve, $name, $ownerHash, $deadline, $noDigest);

        $this->commands->dispatch(new RecordProgramImageCommand($reservationChange));

        $prepare();

        $this->assertSources($definition);

        $this->docker->buildWithOutput(new DockerImage($name, $definition->recipe->dockerfile()), $deadline, $receive);

        $this->assertSources($definition);

        $built = $this->docker->inspectImage($name)->getOrThrow(ImageBuildFailed::unfinished($name));

        if (! $lock->isOwnedByCurrentProcess()) {
            throw ProgramImageInterrupted::lockLost($definition->key);
        }

        $builtId = new Some($built->id);

        $publicationChange = $this->changeOf(
            $definition,
            $machine,
            ImageOperation::Publish,
            $name,
            $ownerHash,
            $deadline,
            $builtId,
        );

        $this->commands->dispatch(new RecordProgramImageCommand($publicationChange));

        return $this->verifiedWinner($wanted)->map(
            fn (ProgramImage $winner): SourceImage => $this->held($definition, $winner),
        )
            ->getOrThrow(ImageBuildFailed::unfinished($name));
    }

    /**
     * The image published for the change's key, when Docker still holds the bytes it was published with; one whose tag
     * now points at other bytes, or at nothing, is retired.
     *
     * @param  ImageChange  $change
     * @return Option<ProgramImage>
     */
    private function verifiedWinner(ImageChange $change): Option
    {
        foreach (ProgramImage::query()->winnerFor($change)->option() as $winner) {
            $inspected = $this->docker->inspectImage($winner->private_tag)->map(self::idOf(...));

            if ($inspected->isDefined() && $winner->image_digest->select($inspected->get())->isDefined()) {
                return new Some($winner);
            }

            $retirement = $change->retiring($winner->private_tag);

            $this->commands->dispatch(new RecordProgramImageCommand($retirement));
        }

        return None::create();
    }

    /**
     * The winner as a part, held for a start.
     */
    private function held(ImageDefinition $definition, ProgramImage $winner): SourceImage
    {
        $digest = $winner->image_digest->get();

        $change = ImageChange::from([
            'operation' => ImageOperation::Hold,
            'installation' => $winner->installation,
            'machine' => $winner->machine,
            'platform' => $winner->platform,
            'key' => $winner->content_key,
            'tag' => $winner->private_tag,
            'generation' => $winner->generation,
            'ownerHash' => '',
            'expiresAt' => CarbonImmutable::now()->addMinutes(self::HOLD_MINUTES_LIMIT),
            'imageDigest' => new Some($digest),
            'useKey' => new Some('start:'.strtolower((string) Str::ulid())),
        ]);

        $this->commands->dispatch(new RecordProgramImageCommand($change));

        return self::sourceOf($definition, $winner);
    }

    /**
     * The published image of the definition as a source, named by the id Docker gave it.
     */
    private static function sourceOf(ImageDefinition $definition, ProgramImage $winner): SourceImage
    {
        $digest = $winner->image_digest->get();

        return SourceImage::from([
            'key' => $definition->key,
            'reference' => $digest,
            'folder' => $definition->folder,
            'digest' => $digest,
        ]);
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
     * A change to the definition's image on this installation and machine.
     *
     * @param  ImageDefinition  $definition
     * @param  ImageMachine  $machine
     * @param  ImageOperation  $operation
     * @param  string  $tag
     * @param  string  $ownerHash
     * @param  CarbonImmutable  $expiresAt
     * @param  Option<string>  $imageDigest
     * @return ImageChange
     */
    private function changeOf(
        ImageDefinition $definition,
        ImageMachine $machine,
        ImageOperation $operation,
        string $tag,
        string $ownerHash,
        CarbonImmutable $expiresAt,
        Option $imageDigest,
    ): ImageChange {
        return ImageChange::from([
            'operation' => $operation,
            'installation' => $this->installation->value(),
            'machine' => $machine->id,
            'platform' => $machine->platform(),
            'key' => $definition->key,
            'tag' => $tag,
            'generation' => 1,
            'ownerHash' => $ownerHash,
            'expiresAt' => $expiresAt,
            'imageDigest' => $imageDigest,
            'useKey' => None::create(),
        ]);
    }

    /**
     * The change that only names the definition's key, to find the image published for it.
     */
    private function wantedChangeOf(ImageDefinition $definition, ImageMachine $machine): ImageChange
    {
        return $this->changeOf(
            $definition,
            $machine,
            ImageOperation::Hold,
            '',
            '',
            CarbonImmutable::now(),
            None::create(),
        );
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

        throw ProgramImageInterrupted::lockUnverifiable($name);
    }

    /**
     * The name of the lock of the change's key on its installation, machine and platform.
     */
    private static function lockNameOf(ImageChange $change): string
    {
        return "program-image:{$change->installation}:{$change->machine}:{$change->platform}:{$change->key}";
    }

    /**
     * Drops what a build printed, for a build nobody reads the output of.
     */
    private static function discard(): void {}
}
