<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RequestToolkitBuild;

use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\TargetObservation;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Makes or finds the build of the chosen toolkits for the provider's target and queues a new one; waits for the
 * target first when it is not known yet.
 *
 * @extends Command<Option<ToolkitBuildResource>>
 */
final readonly class RequestToolkitBuildCommand extends Command
{
    /**
     * @param  list<string>  $pins  the chosen toolkits, each as key@version
     * @param  string  $providerKey
     * @param  bool  $isImageBuild  whether the request can add an image build's waiting agents
     * @param  Option<TargetObservation>  $observation  what Docker showed of the target, when the request follows an observation
     * @param  Option<ToolkitManifestData>  $manifest  the manifest already resolved for this build request
     * @param  Option<string>  $observationFailure  why the provider's target could not be observed
     */
    public function __construct(
        public array $pins,
        public string $providerKey,
        public bool $isImageBuild = false,
        public Option $observation = new None(),
        public Option $manifest = new None(),
        public Option $observationFailure = new None(),
    ) {}
}
