<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\Exceptions\LockedFileMismatch;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dto\ImageSeal;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\ImageSealReader;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverImageResolver;
use App\Engine\Sessions\Dto\SourceImage;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Toolkits\Commands\RepairToolkitBuild\RepairToolkitBuildCommand;
use Domain\Toolkits\Commands\SealToolkitBuild\SealToolkitBuildCommand;
use Domain\Toolkits\Data\SealData;
use Domain\Toolkits\Dto\SealedImage;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Exceptions\ImageContextRefused;
use Domain\Toolkits\Exceptions\ReleaseFileRefused;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Jobs\ProposeStoredLines;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\UnapprovedLinesReader;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

/**
 * Gives an agent image its seal: the protected files of the provider image it was built on.
 */
final readonly class ToolkitImageSealer
{
    private const int BUILD_SECONDS = 600;

    /**
     * What the name of an image built only to test a tool starts with.
     */
    private const string TEST_NAME_PREFIX = 'journal-toolkit-test:';

    public function __construct(
        private DriverImageResolver $images,
        private InstallStepRenderer $renderer,
        private ImageSealReader $seals,
        private AccountProviderRegistry $providers,
        private UnapprovedLinesReader $unapproved,
        private CommandBus $commands,
        private Dispatcher $jobs,
    ) {}

    /**
     * Seals a build's published image that has no seal, with a layer of the provider's protected files where they
     * differ, or queues it again. Unapproved lines wait. A build that runs on the spot throws its failure here.
     *
     * @param  string  $buildId
     * @return void
     *
     * @throws ArchiveRefused
     * @throws ConnectionException
     * @throws DriverImagePreparing
     * @throws ImageBuildFailed
     * @throws ImageContextRefused
     * @throws LockedFileMismatch
     * @throws ReleaseFileRefused
     * @throws RequestException
     * @throws ToolkitRefused
     */
    public function seal(string $buildId): void
    {
        $build = ToolkitBuild::query()->findOrFail($buildId);

        foreach ($build->publishedImage()->filter(self::isUnsealed(...)) as $receipt) {
            // An image Docker lost is left alone: a start that needs it has it built anew.
            $isLost = $this->images->inspect($receipt->imageDigest)->isEmpty();

            if ($isLost || $this->needsApproval($build)) {
                return;
            }

            try {
                $sealed = $this->sealedOf($build, $receipt);
            } catch (ImageBuildFailed $failure) {
                report($failure);

                $this->commands->dispatch(new RepairToolkitBuildCommand($build->id, $receipt->imageDigest));

                return;
            }

            if ($sealed->isEmpty()) {
                $this->commands->dispatch(new RepairToolkitBuildCommand($build->id, $receipt->imageDigest));

                return;
            }

            $data = SealData::from([
                'unsealedDigest' => $receipt->imageDigest,
                'imageDigest' => $sealed->get()->image->digest,
                'sealDigest' => $sealed->get()->seal->digest,
                'sealPaths' => $sealed->get()->seal->paths->toJson(),
            ]);

            $this->commands->dispatch(new SealToolkitBuildCommand($build->id, $data));
        }
    }

    /**
     * The built image with the provider image's protected paths laid over it; refused when that does not leave them as
     * the provider image has them.
     *
     * @param  string  $name
     * @param  SourceImage  $provider
     * @param  SourceImage  $built
     * @param  ImageSeal  $seal  of the provider image
     * @param  CarbonImmutable  $deadline
     * @param  Closure(string...): void  $receive
     * @return SealedImage
     *
     * @throws ImageBuildFailed
     * @throws DriverImagePreparing
     */
    public function layered(
        string $name,
        SourceImage $provider,
        SourceImage $built,
        ImageSeal $seal,
        CarbonImmutable $deadline,
        Closure $receive,
    ): SealedImage {
        $sealing = $this->renderer->sealing($name, $provider, $built, $seal->paths->restored);
        $image = $this->images->obtain($sealing, $deadline, self::nothingToPrepare(...), $receive);

        if (! $this->holds($provider, $image->digest, $seal)) {
            throw ImageBuildFailed::unsealed();
        }

        return new SealedImage($image, $seal);
    }

    /**
     * What an assembled image of the toolkits is a build of: the image that asked for it, or else a test on the driver,
     * whose builds count together.
     */
    public function nameOf(string $selection, string $providerKey): string
    {
        return $this->imageOf($selection)
            ->map(static fn (ToolkitImage $image): string => $image->buildNameOn($providerKey))
            ->getOrElse(self::TEST_NAME_PREFIX.$providerKey);
    }

    /**
     * The image that asked for a build of the toolkits; none for a test.
     *
     * @param  string  $selection
     * @return Option<ToolkitImage>
     */
    public function imageOf(string $selection): Option
    {
        return ToolkitImage::query()->builtFrom($selection)->oldest('id')->option();
    }

    /**
     * Whether the build runs lines that may not run; those without approval are put before the users.
     */
    private function needsApproval(ToolkitBuild $build): bool
    {
        $unapproved = $this->unapproved->readKnown($build->manifest->entries);

        if ($unapproved === []) {
            return false;
        }

        foreach ($this->imageOf($build->selection_digest) as $image) {
            $this->jobs->dispatch(ProposeStoredLines::of($image->id, $unapproved));
        }

        return true;
    }

    /**
     * The image with its seal; none when Docker no longer holds a provider image to seal it against.
     *
     * @param  ToolkitBuild  $build
     * @param  DriverImageData  $receipt
     * @return Option<SealedImage>
     *
     * @throws DriverImagePreparing
     * @throws ImageBuildFailed
     */
    private function sealedOf(ToolkitBuild $build, DriverImageData $receipt): Option
    {
        $provider = $this->providers->of($build->target->provider);
        $base = $this->baseOf($build, $provider);

        if ($base->isEmpty()) {
            return new None();
        }

        $source = $base->get();
        $built = SourceImage::held($receipt->imageDigest, '/', $receipt->imageDigest);
        // A provider image of an earlier version lacks the files of today, which are then not copied from it.
        $paths = $this->seals->pathsIn($source->digest, $provider->files()->sealPaths());
        $seal = $this->seals->sealOf($source->digest, $paths);

        if ($this->holds($source, $built->digest, $seal)) {
            return new Some(SealedImage::unchanged($built, $seal));
        }

        $name = $this->nameOf($build->selection_digest, $provider->key());
        $deadline = CarbonImmutable::now()->addSeconds(self::BUILD_SECONDS);

        $sealed = $this->layered($name, $source, $built, $seal, $deadline, self::discard(...));

        return new Some($sealed);
    }

    /**
     * The provider image the build was made on while Docker holds it, else the one of now.
     *
     * @param  ToolkitBuild  $build
     * @param  AccountProvider  $provider
     * @return Option<SourceImage>
     */
    private function baseOf(ToolkitBuild $build, AccountProvider $provider): Option
    {
        $made = $build->target->providerImage;

        if ($this->images->inspect($made)->isDefined()) {
            return new Some(SourceImage::held($build->target->providerDigest, '/', $made));
        }

        return $this->images->existingProviderImage($provider);
    }

    /**
     * Whether the image of the digest holds the protected paths as the provider image has them.
     */
    private function holds(SourceImage $provider, string $digest, ImageSeal $seal): bool
    {
        $found = $this->seals->sealOf($digest, $seal->paths);

        return $seal->matches($found)
            && $this->seals->keepsPath($provider->digest, $digest)
            && $this->seals->runsAsAgent($digest);
    }

    /**
     * Whether the receipt is of an image without its seal.
     */
    private static function isUnsealed(DriverImageData $receipt): bool
    {
        return $receipt->lacksSeal();
    }

    /**
     * Prepares nothing, as a seal copies only from images.
     */
    private static function nothingToPrepare(): void {}

    /**
     * Drops what Docker printed.
     */
    private static function discard(string ...$pieces): void {}
}
