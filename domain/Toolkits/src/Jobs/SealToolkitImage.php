<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Sessions\Jobs\Middleware\ReturnWhileImageIsBuilt;
use Domain\Toolkits\Images\ToolkitImageSealer;
use Domain\Toolkits\Models\ToolkitBuild;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Gives the published image of a build its seal, on an image worker.
 */
final class SealToolkitImage implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public int $uniqueFor = 900;

    public string $connection = 'images';

    public string $queue = 'images';

    public int $timeout = 900;

    public function __construct(public readonly string $buildId) {}

    /**
     * The build, so every start that waits for it starts one seal.
     */
    public function uniqueId(): string
    {
        return $this->buildId;
    }

    /**
     * Another worker may build the same image at this moment.
     *
     * @return list<class-string>
     */
    public function middleware(): array
    {
        return [ReturnWhileImageIsBuilt::class];
    }

    /**
     * Seals the image, unless the build is gone.
     */
    public function handle(ToolkitImageSealer $sealer): void
    {
        foreach (ToolkitBuild::findById($this->buildId) as $build) {
            $sealer->seal($build->id);
        }
    }
}
