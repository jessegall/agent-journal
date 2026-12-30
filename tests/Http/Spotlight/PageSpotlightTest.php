<?php

declare(strict_types=1);

namespace Tests\Http\Spotlight;

use App\Http\Spotlight\Enums\SpotlightType;
use App\Http\Spotlight\Sources\PageSpotlight;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PageSpotlight::class)]
final class PageSpotlightTest extends EngineTestCase
{
    public function test_each_page_of_the_navigation_is_a_line_with_its_other_words(): void
    {
        $this->actor();

        $lines = collect($this->app->make(PageSpotlight::class)->items())->keyBy('item.label');
        $help = $lines[__('core.http.help.title')];

        $this->assertSame(SpotlightType::Page, $help->type);
        $this->assertSame([__('core.http.help.words')], $help->words);
    }
}
