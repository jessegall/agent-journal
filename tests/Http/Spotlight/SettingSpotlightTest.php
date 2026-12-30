<?php

declare(strict_types=1);

namespace Tests\Http\Spotlight;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Sources\SettingSpotlight;
use Illuminate\Support\Collection;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SettingSpotlight::class)]
final class SettingSpotlightTest extends EngineTestCase
{
    public function test_the_sections_and_their_settings_are_lines(): void
    {
        $this->actingOwner();

        $lines = $this->lines();
        $health = $lines->firstWhere('item.label', SettingGroup::Health->label());

        $this->assertNotNull($health);

        $this->assertNotNull($lines->first(static fn (SpotlightItemData $line): bool => str_contains(
            $line->place,
            SettingGroup::System->label(),
        )));
    }

    public function test_somebody_who_is_no_owner_is_not_offered_the_sections_of_owners(): void
    {
        $this->actor();

        $labels = $this->lines()->pluck('item.label')->all();

        $this->assertNotContains(SettingGroup::Health->label(), $labels);
        $this->assertNotContains(SettingGroup::SystemLog->label(), $labels);
        $this->assertNotContains(SettingGroup::Extensions->label(), $labels);
    }

    /**
     * @return Collection<int, SpotlightItemData>
     */
    private function lines(): Collection
    {
        return collect($this->app->make(SettingSpotlight::class)->items());
    }
}
