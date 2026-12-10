<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use Domain\Scripts\Commands\RenameScriptTemplate\RenameScriptTemplateCommand;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Models\ScriptTemplate;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

#[TestsCommand(RenameScriptTemplateCommand::class)]
final class RenameScriptTemplateTest extends ScriptTemplateTestCase
{
    public function test_renaming_a_template_preserves_its_source(): void
    {
        $this->journal->owner();
        $source = new ScriptSource('# Review the branch');
        $template = $this->saveTemplate($source);

        $newName = 'Check the branch';
        $this->journal->run(new RenameScriptTemplateCommand($template, $newName));
        $saved = ScriptTemplate::query()->findOrFail($template->id);
        $this->assertSame($newName, $saved->name);
        $this->assertSame($source->text, $saved->script_source->text);
    }
}
