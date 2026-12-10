<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use Domain\Scripts\Commands\SaveScriptTemplate\SaveScriptTemplateCommand;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;

#[TestsRoute('DELETE', 'scripts.remove-template')]
final class RemoveScriptTemplateControllerRemoveTemplateDeleteTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['script_templates', 'profile_draft_edits', 'profile_drafts'];

    public function test_the_template_is_removed(): void
    {
        $journal = $this->journal->owner();
        $template = $this->savedTemplate();
        $route = ['template' => $template->id];

        $journal->delete('scripts.remove-template', $route, headers: $this->requestKey())->assertRedirect();

        $this->assertNull(ScriptTemplate::query()->find($template->id));
    }

    private function savedTemplate(): ScriptTemplate
    {
        $source = new ScriptSource('# Review the branch');
        $saved = $this->journal->run(
            new SaveScriptTemplateCommand(name: 'Branch review', description: 'Ask for the diff.', source: $source),
        )->get();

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
