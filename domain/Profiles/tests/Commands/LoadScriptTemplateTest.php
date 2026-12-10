<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\LoadScriptTemplate\LoadScriptTemplateCommand;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Dtos\ScriptTemplateLoad;
use Domain\Scripts\Enums\TemplateInsertion;
use Domain\Scripts\Exceptions\ScriptInputRefused;
use Domain\Scripts\Tests\Commands\ScriptTemplateTestCase;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

#[TestsCommand(LoadScriptTemplateCommand::class)]
final class LoadScriptTemplateTest extends ScriptTemplateTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    public function test_replacing_and_appending_copy_the_source_and_keep_the_saved_revision(): void
    {
        $profile = StartProfileKey::fromString('agent');
        $oldText = '# Existing';
        $newText = '# Review';
        $old = $this->sourceWithCommand('existing', $oldText);
        $new = $this->sourceWithCommand('review', $newText);
        $this->journal->owner()->installProfiles()->savedProfileDraft($profile, $old);
        $template = $this->saveTemplate($new);

        $append = new ScriptTemplateLoad($template->id, TemplateInsertion::Append, 1);
        $appended = $this->journal->run(new LoadScriptTemplateCommand($profile, $append))->get();

        $joined = "{$oldText}\n\n{$newText}";
        $this->assertSame($joined, $appended->source);
        $this->assertSame(['existing', 'review'], array_column($appended->commands, 'key'));
        $this->assertSame(1, $appended->revision);

        $replace = new ScriptTemplateLoad($template->id, TemplateInsertion::Replace, $appended->workingVersion);
        $replaced = $this->journal->run(new LoadScriptTemplateCommand($profile, $replace))->get();

        $this->assertSame($newText, $replaced->source);
        $this->assertSame(['review'], array_column($replaced->commands, 'key'));
        $saved = ProfileDraft::query()->ofProfile($profile)->with('currentRevision')->first();
        $this->assertSame($oldText, $saved?->sourceAt(1)->text);
    }

    public function test_loading_refuses_a_stale_working_copy_and_conflicting_named_commands(): void
    {
        $profile = StartProfileKey::fromString('agent');
        $oldText = '# Existing';
        $old = $this->sourceWithCommand('review', $oldText);
        $new = $this->sourceWithCommand('review', '# Review', '/bin/cat');
        $this->journal->owner()->installProfiles()->savedProfileDraft($profile, $old);
        $template = $this->saveTemplate($new);
        $stale = new ScriptTemplateLoad($template->id, TemplateInsertion::Replace, 0);
        $conflict = new ScriptTemplateLoad($template->id, TemplateInsertion::Append, 1);

        $this->journal->assertRefused(
            ProfileDraftRefused::class,
            fn () => $this->journal->run(new LoadScriptTemplateCommand($profile, $stale)),
        );
        $this->journal->assertRefused(
            ScriptInputRefused::class,
            fn () => $this->journal->run(new LoadScriptTemplateCommand($profile, $conflict)),
        );

        $saved = ProfileDraft::query()->ofProfile($profile)->with('currentRevision')->first();
        $this->assertSame($oldText, $saved?->workingSource()->text);
    }

    private function sourceWithCommand(string $key, string $text, string $executable = '/bin/echo'): ScriptSource
    {
        return ScriptSource::fromDefinitions($text, [
            $key => [
                'executable' => $executable,
                'arguments' => [],
                'directory' => 'workspace',
                'effects' => ['read'],
                'timeout_seconds' => 1,
            ],
        ]);
    }
}
