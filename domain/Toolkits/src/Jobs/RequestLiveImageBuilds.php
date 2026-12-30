<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Sessions\Contracts\DriverImageResolver;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Models\ToolkitImage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Requests every image agents start on for each driver whose own image changed since its toolkits were built, so none
 * is built while an agent waits for it.
 */
final class RequestLiveImageBuilds implements BusMessage, ShouldQueue
{
    public string $connection = 'images';

    /**
     * Leaves a driver alone that has no image yet, and one whose toolkits stand on its present image.
     */
    public function handle(
        AccountProviderRegistry $providers,
        DriverImageResolver $images,
        BuildTargetResolver $targets,
        Dispatcher $jobs,
    ): void {
        $providerKeys = [];

        foreach ($providers->all() as $provider) {
            if ($images->existingProviderImage($provider)->isEmpty()
                || $targets->currentTarget($provider)->isDefined()) {
                continue;
            }

            $providerKeys[] = $provider->key();
        }

        if ($providerKeys === []) {
            return;
        }

        foreach (ToolkitImage::query()->live()->inPartsById() as $image) {
            foreach ($providerKeys as $providerKey) {
                $jobs->dispatch(new ObserveToolkitTarget($image->live_pins, $providerKey));
            }
        }
    }
}
