<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use Domain\Scripts\Commands\SaveScriptTemplate\SaveScriptTemplateCommand;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Models\ScriptTemplate;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

#[TestsCommand(SaveScriptTemplateCommand::class)]
final class SaveScriptTemplateTest extends ScriptTemplateTestCase
{
    public function test_a_template_is_saved_for_its_actor(): void
    {
        $this->journal->owner();
        $source = new ScriptSource("# Run review\n");
        $template = $this->saveTemplate($source);
        $saved = ScriptTemplate::query()->findOrFail($template->id);

        $this->assertSame(self::TEMPLATE_NAME, $saved->name);
        $this->assertSame(self::TEMPLATE_DESCRIPTION, $saved->description);
        $this->assertSame($source->text, $saved->script_source->text);
        $this->assertSame($this->journal->ownerUser()->id, $saved->owningActor()->id);
    }
}
