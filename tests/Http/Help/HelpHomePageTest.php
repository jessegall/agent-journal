<?php

declare(strict_types=1);

namespace Tests\Http\Help;

use App\Http\Pages\Help\HelpHomePage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

/**
 * The first page of the help: its subjects, the parts for those who build, and the search in all of it.
 */
#[PageTest(HelpHomePage::class)]
final class HelpHomePageTest extends EngineTestCase
{
    public function test_the_first_page_names_the_subjects_and_the_two_parts_for_those_who_build(): void
    {
        $this->actor();

        $this->get('/help')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('reading/Index')
            ->where('contents', null)
            ->where('mainComponent.path', 'pages/help/HelpHome')
            ->where('subjects', static fn (Collection $subjects): bool => $subjects->contains('label', 'Tasks'))
            ->has('parts', 2)
            ->where('parts.1.href', route('help.tools')));
    }

    public function test_the_search_finds_the_words_in_every_part_of_the_help(): void
    {
        $this->actor();

        $this->get('/help?words=automat')->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly('hitGroups', fn (AssertableInertia $reload) => $reload
                ->has('hitGroups', 3)
                ->where('hitGroups.0.hits.0.title', 'How automations work')
                ->where('hitGroups.2.hits', static fn (Collection $hits): bool => $hits->contains('title', 'automations_create'))),
        );
    }
}
