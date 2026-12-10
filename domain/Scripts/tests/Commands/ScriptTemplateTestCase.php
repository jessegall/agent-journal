<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Scripts\Commands\SaveScriptTemplate\SaveScriptTemplateCommand;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;

abstract class ScriptTemplateTestCase extends TestCase
{
    protected const string TEMPLATE_NAME = 'Review';

    protected const string TEMPLATE_DESCRIPTION = 'Review the working tree.';

    use CommitsHookRecords;

    protected const array TABLES = [
        'script_templates',
        'profile_draft_edits',
        'profile_drafts',
        'profile_draft_revisions',
    ];

    protected function saveTemplate(ScriptSource $source): RecordIdentity
    {
        return $this->journal->run(
            new SaveScriptTemplateCommand(name: self::TEMPLATE_NAME, description: self::TEMPLATE_DESCRIPTION, source: $source),
        )->get();
    }
}
