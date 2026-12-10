<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use Domain\Scripts\Commands\RemoveScriptTemplate\RemoveScriptTemplateCommand;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Models\ScriptTemplate;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

#[TestsCommand(RemoveScriptTemplateCommand::class)]
final class RemoveScriptTemplateTest extends ScriptTemplateTestCase
{
    public function test_removing_a_template_takes_it_out_of_the_library(): void
    {
        $this->journal->owner();
        $template = $this->saveTemplate(new ScriptSource('# Review the branch'));

        $this->journal->run(new RemoveScriptTemplateCommand($template));
        $this->assertNull(ScriptTemplate::query()->find($template->id));
    }
}
