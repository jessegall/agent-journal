<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use Domain\Scripts\Commands\SaveScriptTemplate\SaveScriptTemplateCommand;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Tests\TestCase;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;

/**
 * The owner opens the saved script templates.
 */
#[TestsRoute('GET', 'scripts.templates')]
final class ScriptTemplatesControllerTemplatesGetTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['script_templates', 'profile_draft_edits', 'profile_drafts'];

    public function test_the_page_lists_the_saved_templates(): void
    {
        $journal = $this->journal->owner();
        $template = $this->savedTemplate();

        $journal->get('scripts.templates')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('scripts/Templates')
                ->where('results.items.0.label', $template->name)
                ->where('results.items.0.href', route('scripts.template', ['template' => $template->id], false))
                ->missing('target'));
    }

    public function test_another_user_is_refused(): void
    {
        $this->journal->owner()->user('Guest')->actAs('Guest')->get('scripts.templates')->assertForbidden();
    }

    private function savedTemplate(): ScriptTemplate
    {
        $source = new ScriptSource('# Review the branch');
        $saved = $this->journal->run(
            new SaveScriptTemplateCommand(name: 'Branch review', description: 'Ask for the diff.', source: $source),
        )->get();

        return ScriptTemplate::query()->findOrFail($saved->id);
    }
}
