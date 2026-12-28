<?php

declare(strict_types=1);

namespace Domain\Toolkits\Listeners;

use App\Engine\Sessions\Events\DriverImagePublished;
use Domain\Toolkits\Jobs\RequestLiveImageBuilds;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Has the images with toolkits built anew once a driver has an image of a later version, as after an update.
 */
final readonly class BuildLiveImages
{
    public function __construct(private Dispatcher $jobs) {}

    /**
     * Leaves the building to the workers for images.
     */
    public function handle(DriverImagePublished $event): void
    {
        $this->jobs->dispatch(new RequestLiveImageBuilds());
    }
}
