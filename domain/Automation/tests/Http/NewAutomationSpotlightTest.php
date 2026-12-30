<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Http;

use Domain\Automation\Http\Extensions\NewAutomationSpotlight;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewAutomationSpotlight::class)]
final class NewAutomationSpotlightTest extends EngineTestCase
{
    public function test_the_spotlight_offers_it_under_its_name(): void
    {
        $this->actor();

        [$line] = $this->app->make(NewAutomationSpotlight::class)->items();

        $this->assertSame(__('automation.draft.new'), $line->item->label);
        $this->assertSame('page', $line->item->action->get()->type);

        $href = route('automations.new', absolute: false);

        $this->assertSame($href, $line->item->action->get()->page->href->get());
    }
}
