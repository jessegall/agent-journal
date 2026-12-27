<?php

declare(strict_types=1);

namespace Tests\Http\Help;

use App\Engine\Help\HelpLibrary;
use App\Http\Pages\Help\HelpSubjectPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

/**
 * A page of the help about a subject, and the way to the next one without a reload.
 */
#[TestSubject(HelpSubjectPage::class)]
final class HelpSubjectPageTest extends EngineTestCase
{
    use SwitchesPages;

    public function test_a_page_about_a_subject_comes_with_its_contents_and_what_belongs_to_it(): void
    {
        $this->actor();

        $subject = $this->app->make(HelpLibrary::class)->subjectOf('automation')->get();

        $this->get('/help/subjects/automation/checks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('article.title', 'Checks')
            ->where('article.previous.label', $subject->pages[1]->title)
            ->where('contents.sections.0.isCurrent', true)
            ->where('article.related.0.href', route('help.tools').'#automation'));
    }

    public function test_a_page_or_a_subject_that_is_not_there_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/help/subjects/automation/nothing')->assertNotFound();
        $this->get('/help/subjects/nothing/checks')->assertNotFound();
    }

    public function test_the_next_page_shows_without_a_reload(): void
    {
        $this->actor();

        $address = '/help/subjects/automation/checks';
        $shown = $this->openWhole('/help/subjects/automation/how-automations-work');
        $after = self::shownAfter($shown, $this->switchTo($shown, $address)->assertOk()->json());
        $whole = $this->openWhole($address);

        $this->assertSame($shown['component'], $after['component']);
        $this->assertSame($whole['props']['article'], $after['props']['article']);
    }
}
