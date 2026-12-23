<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\Option;
use Domain\Plugins\Enums\CheckoutScope;

/**
 * One check of a plugin an agent's edits make due: the folder they were made in, the check of
 * the release, the revision of the project's grant it was planned on, and whether a native subagent shares the
 * checkout.
 */
final readonly class PlannedCheck
{
    public function __construct(
        public string $pluginId,
        public WorkingFolder $workingFolder,
        public string $checkKey,
        public int $grantRevision,
        public CheckoutScope $scope,
    ) {}

    /**
     * The values of the state that waits for the check.
     *
     * @return array<string, string|int|bool|Option<string>>
     */
    public function stateValues(): array
    {
        return [
            'pluginId' => $this->pluginId,
            'projectId' => $this->workingFolder->projectId,
            'checkoutId' => $this->workingFolder->checkoutId,
            'checkKey' => $this->checkKey,
            'grantRevision' => $this->grantRevision,
            'isShared' => $this->scope->is(CheckoutScope::Shared),
        ];
    }
}
