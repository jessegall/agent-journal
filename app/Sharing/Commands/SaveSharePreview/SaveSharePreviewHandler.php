<?php

declare(strict_types=1);

namespace App\Sharing\Commands\SaveSharePreview;

use App\Access\Contracts\SharePolicy;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\SharePreview;
use App\Sharing\Support\SavedSharePreview;
use App\Sharing\Support\Share\ShareBudget;
use App\Sharing\Support\Share\ShareScopeFinder;
use App\Support\Reads\Contracts\ReadMeter;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SaveSharePreviewHandler extends SharingCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShareGatewayConfigurationResolver $configuration,

        // ----------[ Dependencies ]----------

        private SharePolicy $policy,
        private ShareScopeFinder $scope,
        private ReadMeter $meter,

    ) {}

    public function handle(SaveSharePreviewCommand $command): SavedSharePreview
    {
        $owner = $command->dispatchedBy();
        $this->policy->assertEditor($owner);
        $root = $command->root;

        $configuration = $this->configuration($command);

        $candidates = $this->scope->discover($root, ShareBudget::forPreview($this->meter));
        $selection = $candidates->selection($command->selectedIds);
        $preview = SharePreview::create($owner->actorId(), $root, $selection, $configuration);

        return new SavedSharePreview($preview->id, $preview->checksum, $candidates);
    }

    private function configuration(SaveSharePreviewCommand $command): ShareGatewayConfiguration
    {
        if ($command->gatewayConfigurationId === null) {
            return $this->configuration->usableDefault()->one()->resolve();
        }

        return $this->configuration->enabledWithId($command->gatewayConfigurationId)->one()->resolve();
    }
}
