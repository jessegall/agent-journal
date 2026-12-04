<?php

declare(strict_types=1);

namespace App\Http\Pages\ProfileScript;

use App\Http\Contracts\LivePageProps;
use App\Http\Enums\PageData;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\PageObject;
use App\Http\Pages\ProfileScript\Resolvers\ProfileScriptResolver;
use App\Http\Pages\ProfileScript\Resolvers\ScriptEditorConversationResolver;
use App\Http\Pages\ProfileScript\Resolvers\ScriptEditorPanelLabelResolver;
use App\Http\Pages\ProfileScript\Resolvers\ScriptEditorPanelResolver;
use App\Http\Pages\ProfileScript\Resolvers\ScriptProfileKeyResolver;
use App\Http\Pages\ProfileScript\Resolvers\ScriptTestPanelResolver;
use App\Profiles\Data\ProfileScriptData;
use App\Scripts\Data\ScriptTestPanelData;
use Inertia\OptionalProp;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The script page of one profile: its draft and the language the editor highlights, completes and checks.
 */
#[TypeScript]
final class ProfileScriptPage extends PageObject
{
    public const string COMPONENT = 'scripts/Index';

    public readonly FormData $checkForm;

    public readonly FormData $editForm;

    public readonly FormData $saveForm;

    public readonly FormData $testForm;

    /** @var array<string, string> */
    #[LiteralTypeScriptType('Record<string, string>')]
    public readonly array $texts;

    public function __construct(
        #[Resolver(ScriptProfileKeyResolver::class)]
        public readonly string $profile,
        #[Resolver(ProfileScriptResolver::class)]
        public readonly Lazy|ProfileScriptData $script,
        #[Resolver(ScriptTestPanelResolver::class)]
        public readonly ScriptTestPanelData $tests,
        #[Resolver(ScriptEditorPanelLabelResolver::class)]
        public readonly string $editorPanelLabel,
        #[Resolver(ScriptEditorPanelResolver::class)]
        public readonly string|Optional $editorPanel,
        #[Resolver(ScriptEditorConversationResolver::class)]
        #[LiteralTypeScriptType('unknown')]
        public readonly OptionalProp|Optional $editorConversation,
    ) {
        $profile = ['profile' => $this->profile];
        $this->checkForm = FormData::forAction('check', 'Check draft', route('scripts.check-draft', $profile, false));
        $this->editForm = FormData::forAction('edit', 'Edit draft', route('scripts.edit-draft', $profile, false));
        $this->saveForm = FormData::forAction('save', 'Save revision', route('scripts.save-revision', $profile, false));
        $this->testForm = FormData::forAction('test', 'Run test', route('scripts.test-draft', $profile, false));
        $this->texts = [
            'check' => 'Check', 'test' => 'Test', 'panel' => 'Side panel',
            'clean' => 'No problems found', 'cleanDetail' => 'The journal checked this working copy.',
            'problems' => ':count problems', 'problem' => '1 problem',
            'checking' => 'Checking…', 'waiting' => 'Waiting to check',
            'saving' => 'Saving…', 'saved' => 'Saved as revision :revision',
            'revision' => 'Revision :revision · working copy :version',
            'firstRevision' => 'Working copy · no saved revision',
            'retry' => 'Try again', 'checkAgain' => 'Check again', 'reloadLanguage' => 'Reload language',
            'readError' => 'The script could not be read',
            'readErrorDetail' => 'The journal did not return this draft. Try reading it again.',
            'loading' => 'Loading the script', 'source' => 'Script source',
            'empty' => 'No script yet',
            'emptyDetail' => 'A script reacts to a hook moment. Start a handler with ON, and finish it with END.',
            'example' => 'Start from an example', 'scratch' => 'Write from scratch',
            'exampleSource' => "ON STOP\n  YIELD \"Review the work before stopping.\"\nEND\n",
            'cursor' => 'Ln :line, Col :column', 'complete' => 'Ctrl Space completes',
            'checksAsYouType' => 'Checks as you type', 'flow' => 'Flow', 'mermaid' => 'Mermaid',
            'flowDetail' => 'Choose a step to jump to its line.',
            'noFlow' => 'The flow shows once the script compiles.',
            'line' => 'Line :line',
            'checkFailed' => 'The check did not answer',
            'checkFailedDetail' => 'Your text is still here. Check it again before saving.',
            'languageChanged' => 'The script language changed',
            'languageDetail' => 'Reload the language to continue editing. Your text stays here.',
            'conflict' => 'The shared draft changed',
            'conflictDetail' => 'A newer change was made while you edited. Your text is still here.',
            'useShared' => 'Use shared draft', 'hideShared' => 'Hide shared draft',
            'openShared' => 'Open revision :revision', 'saveOverShared' => 'Save as revision :revision',
            'firstProblem' => 'Show the first problem',
            'saveRefused' => 'The draft was not saved',
            'editRefused' => 'The edit was refused. Your text is still here.',
            'noAnswer' => 'The journal did not answer. Your text is still here.',
            'noDraft' => 'The journal did not return the draft. Your text is still here.',
            'sharedChange' => 'The shared draft changed at line :line. You can undo it like your own typing.',
            'undo' => 'Undo', 'show' => 'Show',
            'testTitle' => 'Test run :run', 'testDetail' => 'Fake test driver · working copy :version',
            'testEmpty' => 'No test run yet', 'testProtocol' => 'Driver protocol',
            'testRecording' => 'Recorded hook', 'testRun' => 'Run',
            'runOption' => 'Run :run', 'runNewest' => 'Run :run · newest',
            'passedCount' => ':count passed', 'failedCount' => ':count failed',
            'testCancelled' => 'Test cancelled.', 'testRunning' => 'Test running.',
            'testStartFailed' => 'The test did not start.', 'testCancelFailed' => 'The test could not be cancelled.',
            'cancel' => 'Cancel', 'runAgain' => 'Run again', 'passed' => 'Passed', 'failed' => 'Failed',
            'testExpected' => 'Expected', 'testGot' => 'Got', 'testCaptured' => 'Captured, not run',
            'testNoResponse' => 'No response supplied', 'testRefused' => 'Refused by the profile',
            'completionKeys' => 'Enter or Tab picks · Esc closes',
            'completionHooks' => 'Hook moments', 'completionEvents' => 'Events',
            'completionMembers' => 'Members', 'completionKeywords' => 'Statements',
            'completionObjects' => 'Objects', 'completionCommands' => 'Commands',
            'completionStop' => 'Runs before an agent with this profile stops.',
            'completionEvent' => 'Runs when the named event is raised.',
            'completionHook' => 'Runs when this hook moment is reached.',
            'completionMember' => 'Read used by this member',
            'testFooter' => 'Each moment has the shape a real driver sends. Nothing runs outside the test.',
        ];
    }

    public function title(): string
    {
        return "Script of {$this->profile}";
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * @return list<string>
     */
    protected function liveProps(): array
    {
        return ['script', 'editorConversation'];
    }

    /**
     * The test panel, read again whenever a test run of the script changes.
     *
     * @return array<string, mixed>
     */
    protected function extraProps(LivePageProps $live): array
    {
        return ['tests' => $live->readOn(PageData::ScriptTests, fn () => $this->tests)];
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }
}
