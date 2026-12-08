<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Reviews\States;

use App\Settings\Contracts\EnabledSettingsGroup;
use App\Settings\DisabledSettingsGroup;
use App\Http\Pages\Resolvers\CurrentSettingsDataResolver;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\ConditionalState;
use Tests\Fixtures\Domains\Reviews\Settings\ReviewSetting;

/**
 * A review state that runs only while the review settings group is switched on, read from the settings each time.
 */
#[StateType('reviews.reviewing', schemaVersion: 1)]
final class ReviewState extends AgentState implements ConditionalState
{
    public function __construct(
        private readonly ReviewSetting $settings,
        private readonly CurrentSettingsDataResolver $currentSettings,
    ) {}

    public function isEnabled(): bool
    {
        return $this->group() instanceof EnabledSettingsGroup;
    }

    /**
     * How often a review is retried, read from the group as it is now.
     */
    public function retryLimit(): int
    {
        $review = $this->group();

        return $review instanceof EnabledSettingsGroup ? $review->integer($this->settings->retryLimit) : 0;
    }

    private function group(): EnabledSettingsGroup|DisabledSettingsGroup
    {
        return $this->currentSettings->resolve()->group($this->settings->review);
    }

}
