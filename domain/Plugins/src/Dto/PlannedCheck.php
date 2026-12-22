<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

/**
 * One check of a plugin an agent's edits make due: the project and verified checkout they were made in, the check of
 * the release, and the revision of the project's grant it was planned on.
 */
final readonly class PlannedCheck
{
    public function __construct(
        public string $pluginId,
        public string $projectId,
        public string $checkoutId,
        public string $checkKey,
        public int $grantRevision,
    ) {}

    /**
     * The values of the state that waits for the check.
     *
     * @return array<string, string|int>
     */
    public function stateValues(): array
    {
        return [
            'pluginId' => $this->pluginId,
            'projectId' => $this->projectId,
            'checkoutId' => $this->checkoutId,
            'checkKey' => $this->checkKey,
            'grantRevision' => $this->grantRevision,
        ];
    }
}
