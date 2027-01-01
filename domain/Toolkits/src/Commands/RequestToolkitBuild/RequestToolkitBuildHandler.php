<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RequestToolkitBuild;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Data\ImageBuildFailureData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\BuildRequest;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Generator;

#[Handles(RequestToolkitBuildCommand::class)]
final readonly class RequestToolkitBuildHandler extends CommandHandler
{
    public function __construct(
        private ToolkitManifestReader $manifests,
        private BuildTargetResolver $targets,
    ) {}

    /**
     * The build of the toolkits on the provider's target; none for no toolkits or while the target is observed first.
     *
     * @param  RequestToolkitBuildCommand  $command
     * @return Generator<int, object, mixed, Option<ToolkitBuild>>
     */
    public function handle(RequestToolkitBuildCommand $command): Generator
    {
        $manifest = $command->manifest->getOrCall(
            fn (): ToolkitManifestData => $this->manifests->manifestOf($command->pins),
        );

        if ($manifest->keys() === []) {
            return new None();
        }

        foreach ($command->observationFailure as $reason) {
            $failure = new ImageBuildFailureData($command->providerKey, $reason);
            $images = ToolkitImage::query()->withBuildWaits($manifest->digest)->limit(500)->get();

            foreach ($images as $image) {
                $image->failBuildWaits($failure, $manifest->digest);
            }

            return new None();
        }

        $target = $this->targets->targetOf($command->providerKey, $command->observation);

        if ($target->isEmpty()) {
            yield new ObserveToolkitTarget($command->pins, $command->providerKey);

            return new None();
        }

        return yield from $this->buildOn($target->get(), $manifest, $command->isImageBuild);
    }

    /**
     * The build of the toolkits on the target: the one there is, or a new one that runs after the commit.
     *
     * @param  BuildTargetData  $target
     * @param  ToolkitManifestData  $manifest
     * @param  bool  $isImageBuild
     * @return Generator<int, RunToolkitBuild, mixed, Option<ToolkitBuild>>
     */
    private function buildOn(BuildTargetData $target, ToolkitManifestData $manifest, bool $isImageBuild): Generator
    {
        $targetDigest = $target->digest();
        $existing = ToolkitBuild::query()->forSelection($manifest->digest)->forTarget($targetDigest)->option();

        if ($existing->isDefined()) {
            if ($isImageBuild) {
                $existing->get()->takeImageWaits();
            }

            return $existing;
        }

        $request = new BuildRequest($manifest, $manifest->digest, $target, $targetDigest);

        $build = ToolkitBuild::create($request);

        if ($isImageBuild) {
            $build->takeImageWaits();
        }

        yield new RunToolkitBuild($build->id, $build->version);

        return new Some($build);
    }
}
