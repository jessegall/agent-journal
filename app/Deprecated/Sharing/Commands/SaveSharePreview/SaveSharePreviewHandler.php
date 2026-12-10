<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\SaveSharePreview;

use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Concerns\DiscoversShareScope;
use App\Deprecated\Sharing\Exceptions\ShareGatewayUnavailable;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Support\SavedSharePreview;
use App\Deprecated\Sharing\Support\Share\ShareBudget;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Support\Reads\Contracts\ReadMeter;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;
use App\Deprecated\Sharing\Commands\SaveSharePreview\SaveSharePreviewCommand;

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
