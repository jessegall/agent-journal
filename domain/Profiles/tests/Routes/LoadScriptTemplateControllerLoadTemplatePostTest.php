<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Deprecated\Http\Responses\PageActionResponder;
use Domain\Profiles\Tests\TestCase;
use Domain\Scripts\Commands\SaveScriptTemplate\SaveScriptTemplateCommand;
use Domain\Scripts\Data\ScriptSource;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;

#[TestsRoute('POST', 'scripts.load-template')]
final class LoadScriptTemplateControllerLoadTemplatePostTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['script_templates', 'profile_draft_edits', 'profile_drafts'];

    public function test_the_profile_editor_lists_and_loads_a_built_in_template(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $profile = ['profile' => 'agent'];
        $source = new ScriptSource('# Review the branch');
        $saved = $journal->run(
            new SaveScriptTemplateCommand(name: 'Branch review', description: 'Ask for the diff.', source: $source),
        )->get();
        $journal->get('scripts.profile-script', $profile)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->missing('savedTemplates')
                ->missing('templateExamples')
                ->reloadOnly(['savedTemplates', 'templateExamples'], fn (AssertableInertia $picker) => $picker
                    ->where('templateExamples.0.key', 'review-a-working-tree')
                    ->where('savedTemplates.saved.data.0.key', $saved->id)
                    ->missing('savedTemplates.saved.data.0.source')
                    ->where('savedTemplates.saved.meta.prev_page_url', null)
                    ->where('savedTemplates.saved.meta.next_page_url', null)
                    ->has('savedTemplates.saved.links')));

        $journal->post('scripts.load-template', $profile, payload: [
            'template' => 'review-a-working-tree',
            'insertion' => 'replace',
            'version' => 0,
        ], headers: $this->requestKey())
            ->assertRedirect()
            ->assertInertiaFlash('editedDraft')
            ->assertInertiaFlash(PageActionResponder::NOTICE);

        $journal->get('scripts.profile-script', $profile)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->loadDeferredProps(fn (AssertableInertia $loaded) => $loaded
                    ->where('script.draft.workingVersion', 1)
                    ->where('script.draft.revision', 0)
                    ->where(
                        'script.draft.source',
                        fn (string $source): bool => str_contains($source, 'Read the diff'),
                    )));
    }

    /**
     * @return array<string, string>
     */
    private function requestKey(): array
    {
        return ['Idempotency-Key' => (string) Str::ulid()];
    }
}
