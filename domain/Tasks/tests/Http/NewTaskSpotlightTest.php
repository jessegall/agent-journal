<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Http;

use Domain\Tasks\Http\Extensions\NewTaskSpotlight;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewTaskSpotlight::class)]
final class NewTaskSpotlightTest extends EngineTestCase
{
    public function test_the_spotlight_offers_it_under_its_name(): void
    {
        $this->actor();

        [$line] = $this->app->make(NewTaskSpotlight::class)->items();

        $this->assertSame(__('tasks.actions.label'), $line->item->label);
        $this->assertSame('words', $line->item->action->get()->type);
        $this->assertTrue($line->takesWords);
        $this->assertSame('title', $line->item->action->get()->field);
    }
}
