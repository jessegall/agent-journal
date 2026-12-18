<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RequestToolkitBuild;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Catalog\ToolkitManifestReader;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\BuildRequest;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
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
        $manifest = $this->manifests->manifestOf($command->pins);

        if ($manifest->keys() === []) {
            return new None();
        }

        $target = $this->targets->targetOf($command->providerKey, $command->observation);

        if ($target->isEmpty()) {
            yield new ObserveToolkitTarget($command->pins, $command->providerKey);

            return new None();
        }

        return yield from $this->buildOn($target->get(), $manifest);
    }

    /**
     * The build of the toolkits on the target: the one there is, or a new one that runs after the commit.
     *
     * @param  BuildTargetData  $target
     * @param  ToolkitManifestData  $manifest
     * @return Generator<int, RunToolkitBuild, mixed, Option<ToolkitBuild>>
     */
    private function buildOn(BuildTargetData $target, ToolkitManifestData $manifest): Generator
    {
        $targetDigest = $target->digest();
        $existing = ToolkitBuild::query()->forSelection($manifest->digest)->forTarget($targetDigest)->option();

        if ($existing->isDefined()) {
            return $existing;
        }

        $request = BuildRequest::from([
            'manifest' => $manifest,
            'selectionDigest' => $manifest->digest,
            'target' => $target,
            'targetDigest' => $targetDigest,
        ]);

        $build = ToolkitBuild::create($request);

        yield new RunToolkitBuild($build->id, $build->version);

        return new Some($build);
    }
}
