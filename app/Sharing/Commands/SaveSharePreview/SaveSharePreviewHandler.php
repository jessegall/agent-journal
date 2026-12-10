<?php

declare(strict_types=1);

namespace App\Sharing\Commands\SaveSharePreview;

use App\Resolvers\Sharing\Scopes\GatewayConfigurationScope;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Concerns\DiscoversShareScope;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Support\SavedSharePreview;
use App\Sharing\Support\Share\ShareBudget;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Support\Reads\Contracts\ReadMeter;
use App\Support\Resolver\Attributes\Scoped;

final readonly class SaveSharePreviewHandler extends SharingCommandHandler
{
    use DiscoversShareScope;

    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(new GatewayConfigurationScope())]
        private ShareGatewayConfigurationResolver $configuration,

        // ----------[ Dependencies ]----------

        private ShareRecordRegistry $shareRecords,
        private ReadMeter $meter,

    ) {}

    public function handle(SaveSharePreviewCommand $command): SavedSharePreview
    {
        $owner = $command->actor();
        $root = $command->root;

        $configuration = $this->configuration->resolve();

        $candidates = $this->discoverShareScope($root, ShareBudget::forPreview($this->meter));
        $selection = $candidates->selection($command->selectedIds);
        $preview = $configuration->createSharePreview($owner->actorId(), $root, $selection);

        return new SavedSharePreview($preview->id, $preview->checksum, $candidates);
    }
}
