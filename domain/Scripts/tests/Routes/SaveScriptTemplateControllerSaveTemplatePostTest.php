<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;

#[TestsRoute('POST', 'scripts.save-template')]
final class SaveScriptTemplateControllerSaveTemplatePostTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['script_templates', 'profile_draft_edits', 'profile_drafts'];

    public function test_a_template_is_saved_with_its_source_and_commands_as_typed(): void
    {
        $source = "  # Keep the source as typed\n";
        $arguments = [' diff ', ''];
        $this->journal->owner()->post('scripts.save-template', payload: [
            'name' => 'Branch review',
            'description' => 'Ask for the diff before approving.',
            'source' => $source,
            'commands' => [
                'review' => [
                    'executable' => '/bin/echo',
                    'arguments' => $arguments,
                    'directory' => 'workspace',
                    'effects' => ['read'],
                    'timeout_seconds' => 1,
                ],
            ],
        ], headers: $this->requestKey())->assertRedirect();

        $template = ScriptTemplate::query()->sole();
        $this->assertSame($source, $template->script_source->text);
        $this->assertSame($arguments, $template->script_source->commands[0]->arguments);
    }

    public function test_another_user_is_refused(): void
    {
        $journal = $this->journal->owner()->user('Guest')->actAs('Guest');
        $journal->post('scripts.save-template', payload: [
            'name' => 'A template',
            'description' => 'Example source.',
            'source' => '# Example',
        ], headers: $this->requestKey())->assertForbidden();
    }

    /**
     * @return array<string, string>
     */
    private function requestKey(): array
    {
        return ['Idempotency-Key' => (string) Str::ulid()];
    }
}
