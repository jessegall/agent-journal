<?php

declare(strict_types=1);

namespace App\Sharing\Commands\SaveSharePreview;

use App\Access\Contracts\SharePolicy;
use App\Resolvers\Sharing\Scopes\GatewayConfigurationScope;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Support\SavedSharePreview;
use App\Sharing\Support\Share\ShareBudget;
use App\Sharing\Support\Share\ShareScopeFinder;
use App\Support\Reads\Contracts\ReadMeter;
use App\Support\Resolver\Attributes\Scoped;

// ----------[ Scopes ]----------

#[Scoped(ShareGatewayConfiguration::class, new GatewayConfigurationScope())]

final readonly class SaveSharePreviewHandler extends SharingCommandHandler
{
    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ShareGatewayConfigurationResolver $configuration,

        // ----------[ Dependencies ]----------

        private SharePolicy $policy,
        private ShareScopeFinder $scope,
        private ReadMeter $meter,

    ) {}

    public function handle(SaveSharePreviewCommand $command): SavedSharePreview
    {
        $owner = $command->actor();
        $this->policy->assertEditor($owner);
        $root = $command->root;

        $configuration = $this->configuration->resolve();

        $candidates = $this->scope->discover($root, ShareBudget::forPreview($this->meter));
        $selection = $candidates->selection($command->selectedIds);
        $preview = $configuration->createSharePreview($owner->actorId(), $root, $selection);

        return new SavedSharePreview($preview->id, $preview->checksum, $candidates);
    }
}
