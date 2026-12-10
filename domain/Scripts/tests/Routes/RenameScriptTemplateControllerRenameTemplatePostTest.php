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

#[TestsRoute('POST', 'scripts.rename-template')]
final class RenameScriptTemplateControllerRenameTemplatePostTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['script_templates', 'profile_draft_edits', 'profile_drafts'];

    public function test_the_template_is_renamed(): void
    {
        $journal = $this->journal->owner();
        $template = $this->savedTemplate();
        $newName = 'Review checklist';
        $route = ['template' => $template->id];

        $journal->post('scripts.rename-template', $route, payload: ['name' => $newName], headers: $this->requestKey())
            ->assertRedirect();

        $this->assertSame($newName, $template->refresh()->name);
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
