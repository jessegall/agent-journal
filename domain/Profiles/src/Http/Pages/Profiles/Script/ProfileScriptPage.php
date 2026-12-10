<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\ChildPages\ChildPageRegistry;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\PagePropertySet;
use App\Deprecated\Http\Pages\ChildPages\Data\PagePanelData;
use App\Deprecated\Http\Pages\ListPage\Data\FormData;
use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Http\ViewerScope;
use Domain\Profiles\Data\ProfileLanguageData;
use Domain\Profiles\Data\ProfileScriptData;
use Domain\Profiles\Http\Pages\Profiles\Script\Resolvers\LatestTestDataResolver;
use Domain\Profiles\Http\Pages\Profiles\Script\Resolvers\ProfileScriptDataResolver;
use Domain\Profiles\Http\Pages\Profiles\Script\Resolvers\ScriptExamplesDataResolver;
use Domain\Profiles\Http\Pages\Profiles\Script\Resolvers\ScriptPlaySetupDataResolver;
use Domain\Profiles\Http\Pages\Profiles\Script\Resolvers\ScriptProfileDataResolver;
use Domain\Profiles\Http\Pages\Profiles\Script\Resolvers\SavedTemplatesDataResolver;
use Domain\Profiles\Http\Pages\Profiles\Script\Resolvers\ScriptTestInputsDataResolver;
use Domain\Profiles\Http\Pages\Profiles\Script\Resolvers\ScriptTestRunsDataResolver;
use Domain\Profiles\Http\Pages\Profiles\Script\Resolvers\TemplateExamplesDataResolver;
use Domain\Profiles\Http\Profiles\Script\ProfileLanguage;
use Domain\Profiles\Http\Requests\Scripts\ProfileScriptRequest;
use Domain\Scripts\Data\ScriptExample;
use Domain\Scripts\Data\SavedTemplatesData;
use Domain\Scripts\Data\ScriptTemplateChoice;
use Domain\Scripts\Data\ScriptTestRunData;
use Domain\Scripts\Data\ScriptTestSummaryData;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\Optional as TypeScriptOptional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The script page of one profile: its draft and the language the editor highlights, completes and checks.
 *
 * @deprecated
 */
#[TypeScript]
final class ProfileScriptPage extends PageObject
{
    public const string COMPONENT = 'profiles/Script';

    private const string LOAD_TEMPLATE_LABEL = 'Load template';

    private const string EDITOR_PANELS = 'script-editor';

    #[Computed]
    public ClosureLazy|FormData $validationForm {
        get => Lazy::closure(fn () => $this->draftForm('check', 'Check draft', 'scripts.validate-draft'));
    }

    #[Computed]
    public ClosureLazy|FormData $editForm {
        get => Lazy::closure(fn () => $this->draftForm('edit', 'Edit draft', 'scripts.edit-draft'));
    }

    #[Computed]
    public ClosureLazy|FormData $saveForm {
        get => Lazy::closure(fn () => $this->draftForm('save', 'Save revision', 'scripts.save-revision'));
    }

    #[Computed]
    public ClosureLazy|FormData $testForm {
        get => Lazy::closure(fn () => $this->draftForm('test', 'Run test', 'scripts.test-draft'));
    }

    #[Computed]
    public ClosureLazy|FormData $saveTemplateForm {
        get => Lazy::closure($this->saveTemplateFormData(...));
    }

    #[Computed]
    public ClosureLazy|FormData $loadTemplateForm {
        get => Lazy::closure($this->loadTemplateFormData(...));
    }

    /**
     * @var array<string, string>
     */
    #[Computed]
    #[LiteralTypeScriptType('Record<string, string>')]
    public ClosureLazy|array $texts {
        get => Lazy::closure($this->pageTexts(...));
    }

    /**
     * The script language, kept by the browser until the catalogue it is read from or the viewer's scope changes.
     */
    #[Computed]
    public OnceProp|ProfileLanguageData $language {
        get {
            $catalogue = $this->scriptLanguage->catalogueDigest();
            $key = $this->scope->key()->for('language', $catalogue);

            return new OnceProp($this->scriptLanguage->language(...))->as($key);
        }
    }

    /** @var ClosureLazy|list<PagePanelData> */
    #[Computed]
    public ClosureLazy|array $editorPanels {
        get => Lazy::closure(fn () => $this->children->panelsOf(self::EDITOR_PANELS));
    }

    /**
     * @param  OptionalProp|list<ScriptExample>  $examples
     * @param  OptionalProp|list<ScriptTemplateChoice>  $templateExamples
     * @param  OptionalProp|list<ScriptTestRunData>  $testRuns
     * @param  OptionalProp|array<string, array<string, string>>  $testInputs
     * @param  OptionalProp|array<string, list<string>>  $playSetup
     */
    public function __construct(
        #[DataResolver(ScriptProfileDataResolver::class)]
        public readonly string $profile,
        #[TypeScriptOptional]
        #[DataResolver(
            ProfileScriptDataResolver::class,
            invalidatedBy: [PageData::ProfileScript],
            deferGroup: 'script',
            subjectRequest: ProfileScriptRequest::class,
        )]
        public readonly DeferProp|ProfileScriptData $script,
        #[TypeScriptOptional, DataResolver(ScriptExamplesDataResolver::class)]
        #[LiteralTypeScriptType('import("@generated/types/scripts").ScriptExample[]')]
        public readonly OptionalProp|array $examples,
        #[TypeScriptOptional, DataResolver(SavedTemplatesDataResolver::class)]
        public readonly OptionalProp|SavedTemplatesData $savedTemplates,
        #[TypeScriptOptional, DataResolver(TemplateExamplesDataResolver::class)]
        #[LiteralTypeScriptType('import("@generated/types/scripts").ScriptTemplateChoice[]')]
        public readonly OptionalProp|array $templateExamples,
        #[DataResolver(
            LatestTestDataResolver::class,
            invalidatedBy: [PageData::ScriptTests],
            subjectRequest: ProfileScriptRequest::class,
        )]
        public readonly LiveProp|ScriptTestSummaryData|null $latestTest,
        #[TypeScriptOptional, DataResolver(ScriptTestRunsDataResolver::class)]
        #[LiteralTypeScriptType('import("@generated/types/scripts").ScriptTestRunData[]')]
        public readonly OptionalProp|array $testRuns,
        #[TypeScriptOptional, DataResolver(ScriptTestInputsDataResolver::class)]
        #[LiteralTypeScriptType('Record<string, Record<string, string>>')]
        public readonly OptionalProp|array $testInputs,
        #[TypeScriptOptional, DataResolver(ScriptPlaySetupDataResolver::class)]
        #[LiteralTypeScriptType('Record<string, string[]>')]
        public readonly OptionalProp|array $playSetup,
        #[Hidden, FromContainer(ChildPageRegistry::class)]
        public readonly ChildPageRegistry $children,
        #[Hidden, FromContainer(ProfileLanguage::class)]
        public readonly ProfileLanguage $scriptLanguage,
        #[Hidden, FromContainer(ViewerScope::class)]
        public readonly ViewerScope $scope,
    ) {}

    public function title(): string
    {
        return "Script of {$this->profile}";
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * The props the editor's panels add, for this editor only.
     */
    protected function contributePageProperties(PagePropertySet $fields): void
    {
        $this->children->contributePanelProperties(self::EDITOR_PANELS, $fields);
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }

    private function draftForm(string $action, string $label, string $route): FormData
    {
        $address = route($route, ['profile' => $this->profile], false);

        return FormData::forAction($action, $label, $address);
    }

    /**
     * @return array<string, string>
     */
    private function pageTexts(): array
    {
        return [
            'check' => 'Check',
            'test' => 'Playground',
            'panel' => 'Side panel',
            'clean' => 'No problems found',
            'cleanDetail' => 'The journal checked this working copy.',
            'problems' => ':count problems',
            'problem' => '1 problem',
            'checking' => 'Checking…',
            'waiting' => 'Waiting to check',
            'saving' => 'Saving…',
            'saved' => 'Saved as revision :revision',
            'revision' => 'Revision :revision · working copy :version',
            'firstRevision' => 'Working copy · no saved revision',
            'retry' => 'Try again',
            'checkAgain' => 'Check again',
            'reloadLanguage' => 'Reload language',
            'readError' => 'The script could not be read',
            'readErrorDetail' => 'The journal did not return this draft. Try reading it again.',
            'loading' => 'Loading the script',
            'source' => 'Script source',
            'empty' => 'No script yet',
            'emptyDetail' => 'A script reacts to a hook moment. Start a handler with ON, and finish it with END.',
            'scratch' => 'Write from scratch',
            'templateName' => 'Name',
            'templateDescription' => 'Description',
            'loadTemplate' => self::LOAD_TEMPLATE_LABEL,
            'templateSearch' => 'Search templates',
            'savedTemplates' => 'Saved templates',
            'builtInTemplates' => 'Built-in examples',
            'loadingTemplates' => 'Loading templates…',
            'noTemplates' => 'No matching templates',
            'replaceTemplate' => 'Replace working copy',
            'appendTemplate' => 'Append to working copy',
            'previousTemplates' => 'Previous',
            'nextTemplates' => 'Next',
            'templateFailed' => 'The template could not be loaded.',
            'cursor' => 'Ln :line, Col :column',
            'complete' => 'Ctrl Space completes',
            'checksAsYouType' => 'Checks as you type',
            'flow' => 'Flow',
            'flowDetail' => 'Choose a step to jump to its line.',
            'noFlow' => 'The flow shows once the script compiles.',
            'line' => 'Line :line',
            'checkFailed' => 'The check did not answer',
            'checkFailedDetail' => 'Your text is still here. Check it again before saving.',
            'languageChanged' => 'The script language changed',
            'languageDetail' => 'Reload the language to continue editing. Your text stays here.',
            'conflict' => 'The shared draft changed',
            'conflictDetail' => 'A newer change was made while you edited. Your text is still here.',
            'useShared' => 'Use shared draft',
            'hideShared' => 'Hide shared draft',
            'openShared' => 'Open revision :revision',
            'saveOverShared' => 'Save as revision :revision',
            'firstProblem' => 'Show the first problem',
            'saveRefused' => 'The draft was not saved',
            'editRefused' => 'The edit was refused. Your text is still here.',
            'noAnswer' => 'The journal did not answer. Your text is still here.',
            'noDraft' => 'The journal did not return the draft. Your text is still here.',
            'sharedChange' => 'The shared draft changed at line :line. You can undo it like your own typing.',
            'undo' => 'Undo',
            'show' => 'Show',
            'testTitle' => 'Test run :run',
            'testDetail' => 'Fake test driver · working copy :version',
            'testEmpty' => 'No test run yet',
            'testProtocol' => 'Driver protocol',
            'testRecording' => 'Recorded hook',
            'testRun' => 'Run',
            'runOption' => 'Run :run',
            'runNewest' => 'Run :run · newest',
            'passedCount' => ':count passed',
            'failedCount' => ':count failed',
            'testCancelled' => 'Test cancelled.',
            'testRunning' => 'Test running.',
            'testStartFailed' => 'The test did not start.',
            'testCancelFailed' => 'The test could not be cancelled.',
            'cancel' => 'Cancel',
            'runAgain' => 'Run again',
            'passed' => 'Passed',
            'failed' => 'Failed',
            'testExpected' => 'Expected',
            'testGot' => 'Got',
            'testCaptured' => 'Captured, not run',
            'play' => 'Play',
            'pause' => 'Pause',
            'replay' => 'Replay',
            'nextStep' => 'Next step',
            'playResult' => 'Scenario',
            'playAll' => 'All moments',
            'playPosition' => 'Step :step of :total',
            'scriptAgent' => 'Script agent',
            'inboxReaders' => 'Inbox readers',
            'journalAction' => 'Journal',
            'playStage' => 'Rehearsal stage',
            'messageEffect' => 'Message',
            'commandEffect' => 'Command',
            'guidanceEffect' => 'Guidance',
            'scriptExamples' => 'Example library',
            'scriptExampleGroup' => 'Category',
            'workingDraft' => 'Current draft',
            'playExample' => 'Play example',
            'useExample' => 'Use in draft',
            'playTrigger' => 'Trigger',
            'playData' => 'Trigger data (JSON)',
            'playFields' => 'Available fields',
            'playInvalidData' => 'Enter a JSON object for the trigger data.',
            'playNoTrace' => 'The selected trigger ran no instructions.',
            'playPreview' => 'Example source',
            'playExamplePending' => 'Loading examples…',
            'testNoResponse' => 'No response supplied',
            'testRefused' => 'Refused by the profile',
            'completionKeys' => 'Enter or Tab picks · Esc closes',
            'completionHooks' => 'Hook moments',
            'completionEvents' => 'Events',
            'completionMembers' => 'Members',
            'completionKeywords' => 'Statements',
            'completionObjects' => 'Objects',
            'completionCommands' => 'Commands',
            'completionStop' => 'Runs before an agent with this profile stops.',
            'completionEvent' => 'Runs when the named event is raised.',
            'completionHook' => 'Runs when this hook moment is reached.',
            'completionMember' => 'Read used by this member',
            'testFooter' => 'Each moment has the shape a real driver sends. Nothing runs outside the test.',
        ];
    }

    private function loadTemplateFormData(): FormData
    {
        $href = route('scripts.load-template', ['profile' => $this->profile], false);

        return FormData::forAction('load', self::LOAD_TEMPLATE_LABEL, $href);
    }

    private function saveTemplateFormData(): FormData
    {
        $href = route('scripts.save-template', [], false);

        return FormData::forAction('save', 'Save template', $href);
    }
}
