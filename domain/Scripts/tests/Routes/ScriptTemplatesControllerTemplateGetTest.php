<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use Domain\Scripts\Commands\SaveScriptTemplate\SaveScriptTemplateCommand;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Tests\TestCase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;

/**
 * The owner opens a saved script template beside the list by its own address.
 */
#[TestsRoute('GET', 'scripts.template')]
final class ScriptTemplatesControllerTemplateGetTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['script_templates', 'profile_draft_edits', 'profile_drafts'];

    public function test_the_template_in_the_address_is_shown(): void
    {
        $journal = $this->journal->owner();
        $template = $this->savedTemplate();

        $journal->get('scripts.template', ['template' => $template->id])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('scripts/Templates')
                ->where('target.source', $template->script_source->text));
    }

    public function test_another_user_is_refused(): void
    {
        $guest = $this->journal->owner()->user('Guest')->actAs('Guest');

        $guest->get('scripts.template', ['template' => (string) Str::ulid()])->assertForbidden();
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
