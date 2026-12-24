<?php

declare(strict_types=1);

namespace Tests\Http\Help;

use App\Http\Pages\Help\HelpGuidePage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

/**
 * A page of the guide for those who build extensions, made from its own file.
 */
#[PageTest(HelpGuidePage::class)]
final class HelpGuidePageTest extends EngineTestCase
{
    public function test_a_page_of_the_guide_leads_to_its_own_pages_and_to_the_code_of_the_journal(): void
    {
        $this->actor();

        $this->get('/help/guide/overview')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('article.title', 'Developing extensions')
            ->where('contents.chapters.1.label', 'Start here')
            ->where('article.blocks', static function (Collection $blocks): bool {
                $html = $blocks->pluck('html')->implode('');

                return str_contains($html, 'href="'.route('help.guide.show', 'how-it-fits').'"')
                    && str_contains($html, '/blob/main/LICENSE.md"');
            }));
    }

    public function test_a_page_the_guide_does_not_have_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/help/guide/nothing')->assertNotFound();
    }
}
