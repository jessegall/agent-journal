<?php

declare(strict_types=1);

namespace App\Sharing\Commands\SaveSharePreview;

use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Concerns\DiscoversShareScope;
use App\Sharing\Exceptions\ShareGatewayUnavailable;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Support\SavedSharePreview;
use App\Sharing\Support\Share\ShareBudget;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Support\Reads\Contracts\ReadMeter;
use App\Support\Resolver\Attributes\Optional;
use PhpOption\Option;

/**
 * @deprecated
 */
final readonly class SaveSharePreviewHandler extends SharingCommandHandler
{
    use DiscoversShareScope;

    /**
     * @param  ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>>  $configuration
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ShareGatewayConfigurationResolver $configuration,

        // ----------[ Dependencies ]----------

        private ShareRecordRegistry $shareRecords,
        private ReadMeter $meter,

    ) {}

    public function handle(SaveSharePreviewCommand $command): SavedSharePreview
    {
        $owner = $command->actor();
        $root = $command->root;

        $configuration = $this->configurationFor($command->selectedGatewayId());
        $candidates = $this->discoverShareScope($root, ShareBudget::forPreview($this->meter));
        $selection = $candidates->selection($command->selectedIds);
        $preview = $configuration->createSharePreview($owner->actorId(), $root, $selection);

        return new SavedSharePreview($preview->id, $preview->checksum, $candidates);
    }

    /**
     * The enabled gateway configuration the caller chose, or the default one when it chose none.
     *
     * @param  Option<string>  $selected
     *
     * @throws ShareGatewayUnavailable when the chosen one, or a default, is not enabled
     */
    private function configurationFor(Option $selected): ShareGatewayConfiguration
    {
        $enabled = $this->configuration->enabled();
        $found = $selected->isDefined() ? $enabled->byId($selected->get())->resolve() : $enabled->markedDefault()->resolve();

        if ($found->isEmpty()) {
            throw $selected->map(ShareGatewayUnavailable::forConfiguration(...))->getOrCall(ShareGatewayUnavailable::noDefault(...));
        }

        return $found->get();
    }
}
