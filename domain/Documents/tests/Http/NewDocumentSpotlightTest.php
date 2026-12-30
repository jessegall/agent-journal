<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Http;

use App\Http\Enums\PageActionMethod;
use Domain\Documents\Http\Extensions\NewDocumentSpotlight;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewDocumentSpotlight::class)]
final class NewDocumentSpotlightTest extends EngineTestCase
{
    public function test_the_spotlight_offers_it_under_its_name(): void
    {
        $this->actor();

        [$line] = $this->app->make(NewDocumentSpotlight::class)->items();

        $this->assertSame(__('documents.actions.label'), $line->item->label);
        $this->assertSame('page', $line->item->action->get()->type);
        $this->assertFalse($line->takesWords);
        $this->assertSame(PageActionMethod::Post, $line->item->action->get()->page->method);
    }
}
