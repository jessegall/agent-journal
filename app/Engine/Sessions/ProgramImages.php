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
use App\Engine\Drivers\Contracts\ProviderImagePlanner;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Drivers\Exceptions\ProgramStartRefused;
use App\Engine\Sessions\Commands\RecordProgramImage\RecordProgramImageCommand;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Dto\ImagePart;
use App\Engine\Sessions\Dto\ImagePlan;
use App\Engine\Sessions\Enums\ImageOperation;
use App\Engine\Sessions\Exceptions\ProgramImageInterrupted;
use App\Engine\Sessions\Models\ProgramImage;
use App\Engine\Settings\InstallationId;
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
final readonly class ProgramImages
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
        private ProviderImagePlanner $planner,
    ) {}

    /**
     * The provider's agent image, built once and then reused by its key.
     */
    public function providerImage(AccountProvider $provider): ImagePart
    {
        $plan = $this->planner->plan($provider);
        $deadline = CarbonImmutable::now()->addSeconds(self::BUILD_SECONDS_LIMIT);

        return $this->obtain($plan, $deadline, fn () => $this->planner->prepare($provider, $plan), self::discard(...));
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
     * @return Option<ImagePart>
     */
    public function existingProviderImage(AccountProvider $provider): Option
    {
        $plan = $this->planner->plan($provider);
        $winner = $this->verifiedWinner($this->lookupOf($plan, $this->docker->imageMachine()));

        return $winner->map(static fn (ProgramImage $published): ImagePart => self::partOf($plan, $published));
    }

    /**
     * The image of the plan: the published one of its key, held, while Docker still holds its bytes, without waiting for
     * a lock a lost worker left; else built under a private tag reserved first, its sources checked before and after the
     * build, then published and held. Losing the key's lock before the end publishes nothing.
     *
     * @param  ImagePlan  $plan
     * @param  CarbonImmutable  $deadline
     * @param  Closure(): void  $prepare  puts the build's files into its folder, when it is built
     * @param  Closure(string): void  $receive  takes what the build printed
     * @return ImagePart
     *
     * @throws ImageBuildFailed
     * @throws ProgramImageInterrupted
     */
    public function obtain(ImagePlan $plan, CarbonImmutable $deadline, Closure $prepare, Closure $receive): ImagePart
    {
        $machine = $this->docker->imageMachine();
        $wanted = $this->lookupOf($plan, $machine);

        foreach ($this->verifiedWinner($wanted) as $winner) {
            return $this->held($plan, $winner);
        }

        $seconds = max(1, (int) CarbonImmutable::now()->diffInSeconds($deadline)) + self::LOCK_MARGIN_SECONDS;
        $lock = $this->keyLock($wanted, $seconds);

        $lock->block($seconds);

        try {
            return $this->obtainHeld(
                $plan,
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
        $removal = ImageChange::removalOf($image);
        $lock = $this->keyLock($removal, self::LOCK_MARGIN_SECONDS);

        $lock->get(function () use ($removal, $isNeeded): void {
            if ($isNeeded()) {
                return;
            }

            $this->docker->removeImageTag($removal->tag);

            if ($this->docker->inspectImage($removal->tag)->isEmpty()) {
                $this->commands->dispatch(new RecordProgramImageCommand($removal));
            }
        });
    }

    /**
     * The image of the plan while the key's lock is held.
     *
     * @throws ImageBuildFailed
     * @throws ProgramImageInterrupted
     */
    private function obtainHeld(
        ImagePlan $plan,
        ImageMachine $machine,
        CarbonImmutable $deadline,
        Closure $prepare,
        Closure $receive,
        Lock $lock,
    ): ImagePart {
        $wanted = $this->lookupOf($plan, $machine);

        foreach ($this->verifiedWinner($wanted) as $winner) {
            return $this->held($plan, $winner);
        }

        $secret = Str::random(48);
        $tag = 'journal-image:'.substr($plan->key, 0, 16).'-'.strtolower((string) Str::ulid());
        $ownerHash = hash('sha256', $secret);
        $reserve = ImageOperation::Reserve;
        $noDigest = None::create();
        $reservation = $this->changeOf($plan, $machine, $reserve, $tag, $ownerHash, $deadline, $noDigest);

        $this->commands->dispatch(new RecordProgramImageCommand($reservation));

        $prepare();

        $this->assertSources($plan);

        $this->docker->buildWithOutput(new DockerImage($tag, $plan->recipe->dockerfile()), $deadline, $receive);

        $this->assertSources($plan);

        $built = $this->docker->inspectImage($tag)->getOrThrow(ImageBuildFailed::unfinished($tag));

        if (! $lock->isOwnedByCurrentProcess()) {
            throw ProgramImageInterrupted::lockLost($plan->key);
        }

        $builtId = new Some($built->id);
        $publication = $this->changeOf($plan, $machine, ImageOperation::Publish, $tag, $ownerHash, $deadline, $builtId);

        $this->commands->dispatch(new RecordProgramImageCommand($publication));

        return $this->verifiedWinner($wanted)->map(fn (ProgramImage $winner): ImagePart => $this->held($plan, $winner))
            ->getOrThrow(ImageBuildFailed::unfinished($tag));
    }

    /**
     * The image published for the change's key, when Docker still holds the bytes it was published with; one whose tag
     * now points at other bytes, or at nothing, is retired.
     *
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
    private function held(ImagePlan $plan, ProgramImage $winner): ImagePart
    {
        $digest = $winner->image_digest->get();

        $hold = ImageChange::from([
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

        $this->commands->dispatch(new RecordProgramImageCommand($hold));

        return self::partOf($plan, $winner);
    }

    /**
     * The published image of the plan as a part, named by the id Docker gave it.
     */
    private static function partOf(ImagePlan $plan, ProgramImage $winner): ImagePart
    {
        $digest = $winner->image_digest->get();

        return ImagePart::from([
            'key' => $plan->key,
            'reference' => $digest,
            'directory' => $plan->directory,
            'digest' => $digest,
        ]);
    }

    /**
     * Refuses a build whose parts Docker no longer holds with the bytes they were checked with.
     *
     * @throws ImageBuildFailed
     */
    private function assertSources(ImagePlan $plan): void
    {
        foreach ($plan->parts as $part) {
            if (! $this->holdsPart($part)) {
                throw ImageBuildFailed::unfinished($part->reference);
            }
        }
    }

    /**
     * Whether Docker holds the part with the bytes it was checked with.
     */
    private function holdsPart(ImagePart $part): bool
    {
        return $this->docker->inspectImage($part->reference)->map(self::idOf(...))->select($part->digest)->isDefined();
    }

    /**
     * The id Docker gave an image.
     */
    private static function idOf(ImageInspection $image): string
    {
        return $image->id;
    }

    /**
     * A change to the plan's image on this installation and machine.
     *
     * @param  ImagePlan  $plan
     * @param  ImageMachine  $machine
     * @param  ImageOperation  $operation
     * @param  string  $tag
     * @param  string  $ownerHash
     * @param  CarbonImmutable  $expiresAt
     * @param  Option<string>  $imageDigest
     * @return ImageChange
     */
    private function changeOf(
        ImagePlan $plan,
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
            'key' => $plan->key,
            'tag' => $tag,
            'generation' => 1,
            'ownerHash' => $ownerHash,
            'expiresAt' => $expiresAt,
            'imageDigest' => $imageDigest,
            'useKey' => None::create(),
        ]);
    }

    /**
     * The change that only names the plan's key, to find the image published for it.
     */
    private function lookupOf(ImagePlan $plan, ImageMachine $machine): ImageChange
    {
        return $this->changeOf(
            $plan,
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
    private static function discard(string $printed): void {}
}
