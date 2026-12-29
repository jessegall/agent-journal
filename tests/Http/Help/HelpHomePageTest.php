<?php

declare(strict_types=1);

namespace Tests\Http\Help;

use App\Engine\Help\HelpLibrary;
use App\Enums\Icon;
use App\Http\Pages\Help\HelpHomePage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The first page of the help: its subjects, the parts for those who build, and the search in all of it.
 */
#[TestSubject(HelpHomePage::class)]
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
            ->has('areas', 2)
            ->where('areas.1.href', route('help.tools')));
    }

    public function test_a_subject_of_a_domain_without_a_menu_entry_has_an_icon_of_its_own(): void
    {
        $this->actor();

        $library = $this->app->make(HelpLibrary::class);

        foreach ([
            'memory' => Icon::Bulb,
            'journal-links' => Icon::Users,
            'terminals' => Icon::Laptop,
        ] as $key => $icon) {
            $this->assertSame($icon, $library->subjectOf($key)->get()->icon, $key);
        }
    }

    public function test_without_a_front_the_help_of_the_journal_is_the_first_page(): void
    {
        $this->actor();

        $this->get('/help/journal')->assertRedirect(route('help'));
    }

    public function test_the_search_finds_the_words_in_every_part_of_the_help(): void
    {
        $this->actor();

        $subject = $this->app->make(HelpLibrary::class)->subjectOf('automation')->get();

        $this->get('/help?words=automat')->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly('hitGroups', fn (AssertableInertia $reload) => $reload
                ->has('hitGroups', 3)
                ->where('hitGroups.0.hits.0.title', $subject->pages[0]->title)
                ->where(
                    'hitGroups.2.hits',
                    static fn (Collection $hits): bool => $hits->contains('title', 'automations_create'),
                )),
        );
    }
}
