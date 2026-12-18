<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\Option;
use App\Engine\Sessions\ProgramImageStore;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Exceptions\ToolkitBuildPending;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Jobs\RepairBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitSelection;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Reads the image a new session of a profile starts on: only one whose programs were proven, built on the agent image
 * the driver has now.
 */
final readonly class VerifiedProgramReader
{
    public function __construct(
        private BuildTargetResolver $targets,
        private ProgramImageStore $images,
        private Dispatcher $jobs,
    ) {}

    /**
     * The checked image of the profile on the provider; none for a profile without toolkits.
     *
     * @param  string  $profileId
     * @param  AccountProvider  $provider
     * @return Option<ProgramImageData>
     *
     * @throws ToolkitBuildPending
     * @throws ToolkitRefused
     */
    public function imageOf(string $profileId, AccountProvider $provider): Option
    {
        return ToolkitSelection::query()
            ->forProfile($profileId)
            ->active()
            ->withPrograms()
            ->option()
            ->map($this->imageFor(?, $provider));
    }

    /**
     * The image of the selection's applied choice. A choice without a build for the driver's image of now needs one
     * first, and one whose image Docker lost has it built again.
     */
    private function imageFor(ToolkitSelection $selection, AccountProvider $provider): ProgramImageData
    {
        $build = $this->targets->currentTarget($provider)->flatMap(self::buildFor($selection, ?));

        if ($build->isEmpty()) {
            $this->jobs->dispatch(new ObserveToolkitTarget($selection->profile_id, $provider->key()));

            throw ToolkitBuildPending::forStart();
        }

        $found = $build->get();

        if ($found->isInProgress()) {
            throw ToolkitBuildPending::forStart();
        }

        $image = $found->publishedImage()->getOrThrow(ToolkitRefused::buildFailed($found->manifest->chosenLine()));

        if ($this->images->inspect($image->imageDigest)->isEmpty()) {
            $this->jobs->dispatch(new RepairBuild($found->id, $image->imageDigest));

            throw ToolkitBuildPending::forStart();
        }

        return $image;
    }

    /**
     * The build of the selection's applied choice on the target; none before it is made.
     *
     * @return Option<ToolkitBuild>
     */
    private static function buildFor(ToolkitSelection $selection, BuildTargetData $target): Option
    {
        $targetDigest = $target->digest();

        return $selection->applied_digest->flatMap(self::buildOn(?, $targetDigest));
    }

    /**
     * The build of the toolkits with the digest for the target.
     *
     * @return Option<ToolkitBuild>
     */
    private static function buildOn(string $selectionDigest, string $targetDigest): Option
    {
        return ToolkitBuild::query()->forSelection($selectionDigest)->forTarget($targetDigest)->option();
    }
}
