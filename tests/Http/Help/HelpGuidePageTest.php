<?php

declare(strict_types=1);

namespace Tests\Http\Help;

use App\Engine\Help\HelpLibrary;
use App\Http\Pages\Help\HelpGuidePage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A page of the guide for those who build extensions, made from its own file.
 */
#[TestSubject(HelpGuidePage::class)]
final class HelpGuidePageTest extends EngineTestCase
{
    public function test_a_page_of_the_guide_leads_to_its_own_pages_and_to_the_code_of_the_journal(): void
    {
        $this->actor();

        $guide = $this->app->make(HelpLibrary::class)->guide();

        $this->get('/help/guide/overview')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('article.title', $guide->opening->title)
            ->where('contents.chapters.1.label', $guide->chapters[0]->title)
            ->where('article.blocks', static function (Collection $blocks): bool {
                $html = $blocks->pluck('html')->implode('');

                return str_contains($html, 'href="'.route('help.guide.show', 'how-it-fits').'"')
                    && str_contains($html, '/LICENSE.md"');
            }));
    }

    public function test_a_page_the_guide_does_not_have_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/help/guide/nothing')->assertNotFound();
    }
}
