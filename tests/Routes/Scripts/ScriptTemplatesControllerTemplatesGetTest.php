<?php

declare(strict_types=1);

namespace Tests\Routes\Scripts;

use App\Scripts\Commands\SaveScriptTemplate\SaveScriptTemplateCommand;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Models\ScriptTemplate;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\TestCase;

#[TestsRoute('GET', 'scripts.templates')]
final class ScriptTemplatesControllerTemplatesGetTest extends TestCase
{
    use CommitsHookRows;

    protected const array TABLES = ['script_templates', 'profile_draft_edits', 'profile_drafts'];

    public function test_the_page_lists_saved_templates_and_built_in_examples(): void
    {
        $journal = $this->journal->owner();
        $template = $this->savedTemplate();

        $journal->get('scripts.templates', query: ['template' => $template->id])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('scripts/Templates')
                ->where('layout.rows.0.label', $template->name)
                ->where('selected.source', $template->script_source->text));

        $journal->get('scripts.templates', query: ['examples' => 1, 'template' => 'review-a-working-tree'])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('layout.rows.0.key', 'review-a-working-tree')
                ->where('selected.key', 'review-a-working-tree')
                ->missing('selected.rename')
                ->missing('selected.remove'));
    }

    public function test_another_user_is_refused(): void
    {
        $this->journal->owner()->user('Guest')->actAs('Guest')->get('scripts.templates')->assertForbidden();
    }

    private function savedTemplate(): ScriptTemplate
    {
        $source = new ScriptSource('# Review the branch');
        $saved = $this->journal->run(new SaveScriptTemplateCommand('Branch review', 'Ask for the diff.', $source));

        return ScriptTemplate::query()->findOrFail($saved->id);
    }

    /**
     * @return array<string, string>
     */
    private function requestKey(): array
    {
        return ['Idempotency-Key' => (string) Str::ulid()];
    }
}
