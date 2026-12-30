<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Http;

use Domain\Machines\Http\Extensions\ConnectMachineSpotlight;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConnectMachineSpotlight::class)]
final class ConnectMachineSpotlightTest extends EngineTestCase
{
    public function test_the_spotlight_offers_it_under_its_name(): void
    {
        $this->actor();

        [$line] = $this->app->make(ConnectMachineSpotlight::class)->items();

        $this->assertSame(__('machines.spotlight.connect'), $line->item->label);
        $this->assertSame('page', $line->item->action->get()->type);

        $href = route('settings.machines', absolute: false);

        $this->assertSame($href, $line->item->action->get()->page->href->get());
    }
}
