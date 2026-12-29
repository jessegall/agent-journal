<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Records\Events\RecordShareEvent;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageReader;
use Domain\Documents\Events\DocumentEvent;
use Domain\Documents\Models\Document;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Domain\Notes\Events\NoteEvent;
use Domain\Notes\Models\Note;
use Domain\Notes\Tests\Support\SeedsNotes;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Events\SkillEvent;
use Domain\Skills\Models\Skill;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(PageReader::class)]
final class PageReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsDocuments;
    use SeedsNotes;

    public function test_note_reader_keeps_its_value_events_and_query_counts(): void
    {
        $this->actor();
        $project = $this->project();
        $note = $this->note($project->id);
        $place = RecordReference::to(Note::class, $note->id);
        $href = route('notes.show', $note->id);

        $this->assertPageRead($href, 'reader', $place, [NoteEvent::class], [40, 17, 1]);
    }

    public function test_document_details_keep_their_value_events_and_query_counts(): void
    {
        $this->actor();
        $document = $this->document();
        $place = RecordReference::to(Document::class, $document->id);
        $href = route('documents.details', $document->id);

        $this->assertPageRead($href, 'details', $place, [DocumentEvent::class, RecordShareEvent::class], [18, 6, 1]);
    }

    public function test_skill_details_keep_their_value_events_and_query_counts(): void
    {
        $this->actor();
        $data = CreateSkillData::new(name: 'Releases', description: 'Before a release.', body: 'Tag it.');
        $skill = $this->dispatch(new CreateSkillCommand($data));
        $place = RecordReference::to(Skill::class, $skill->id);
        $href = route('skills.details', $skill->id);

        $this->assertPageRead($href, 'details', $place, [SkillEvent::class], [15, 4, 1]);
    }

    /**
     * Checks the full visit and partial reloads against the reader's original query counts.
     *
     * @param  string  $href
     * @param  string  $prop
     * @param  RecordReference  $place
     * @param  list<class-string>  $groups
     * @param  array{int, int, int}  $counts
     */
    private function assertPageRead(
        string $href,
        string $prop,
        RecordReference $place,
        array $groups,
        array $counts,
    ): void {
        $response = null;
        $visit = $this->questionsOf(function () use ($href, &$response): void {
            $response = $this->get($href);
        });
        $this->assertInstanceOf(TestResponse::class, $response);
        $response->assertInertia(static fn (AssertableInertia $page) => $page->has($prop));
        $value = $response->inertiaProps($prop);
        $only = $this->questionsOf(fn () => $response->assertInertia(
            static fn (AssertableInertia $page) => $page->reloadOnly(
                $prop,
                static fn (AssertableInertia $reload) => $reload->where($prop, $value),
            ),
        ));
        $omitted = $this->questionsOf(fn () => $response->assertInertia(
            static fn (AssertableInertia $page) => $page->reloadOnly(
                'errors',
                static fn (AssertableInertia $reload) => $reload->missing($prop),
            ),
        ));

        $listeners = $response->viewData('page')['liveProps'][$prop]['listeners'];
        $events = array_merge(...array_column($listeners, 'events'));
        $otherId = (string) Str::ulid();
        $other = new RecordReference($place->type, $otherId);

        foreach ($groups as $group) {
            $this->assertContains(DataResolver::broadcastNameAt($group, $place), $events);
            $this->assertNotContains(DataResolver::broadcastNameAt($group, $other), $events);
        }

        $this->assertSame($counts, [count($visit), count($only), count($omitted)]);
    }
}
