<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Machines\Data\MachineNoticeData;
use Domain\Machines\Models\MachineKeys;
use Override;

/**
 * Whether the connection service is down.
 *
 * @implements PageResolver<Option<MachineNoticeData>>
 */
final readonly class ServiceNoticeResolver implements PageResolver
{
    /**
     * The notice with the way to the services page, while the service is silent.
     */
    #[Override]
    public function resolve(): Option
    {
        $isDown = MachineKeys::kept()->filter(static fn (MachineKeys $keys): bool => $keys->silent_since->isDefined())
            ->isDefined();

        return Option::when($isDown, static fn (): MachineNoticeData => MachineNoticeData::from([
            'text' => __('machines.service_down'),
            'href' => route('settings.services', absolute: false),
        ]));
    }
}
