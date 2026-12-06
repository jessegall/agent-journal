<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script;

use App\Http\Contracts\LivePageProps;
use App\Http\Data\InboxScrollScopesData;
use App\Http\Enums\PageData;
use App\Http\LiveEvents;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ChildPages\ChildPageRegistry;
use App\Http\Pages\ChildPages\Data\PagePanelData;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\PageObject;
use App\Http\Pages\Profiles\Script\Resolvers\ProfileScriptResolver;
use App\Http\Pages\Profiles\Script\Resolvers\ScriptExamplesResolver;
use App\Http\Pages\Profiles\Script\Resolvers\ScriptProfileResolver;
use App\Http\Pages\Profiles\Script\Resolvers\ScriptTemplateChoicesResolver;
use App\Http\Pages\Profiles\Script\Resolvers\ScriptTestPanelResolver;
use App\Profiles\Data\ProfileScriptData;
use App\Scripts\Data\ScriptExample;
use App\Scripts\Data\ScriptTemplateChoices;
use App\Scripts\Data\ScriptTestPanelData;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\LaravelData\Support\Lazy\InertiaDeferred;
use Spatie\LaravelData\Support\Lazy\InertiaLazy;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\Optional as TypeScriptOptional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The script page of one profile: its draft and the language the editor highlights, completes and checks.
 */
#[TypeScript]
final class ProfileScriptPage extends PageObject
{
    public const string COMPONENT = 'scripts/Index';

    private const string LOAD_TEMPLATE_LABEL = 'Load template';

    #[Computed]
    public ClosureLazy|FormData $checkForm {
        get => Lazy::closure(fn () => $this->draftForm('check', 'Check draft', 'scripts.check-draft'));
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

    #[Computed, TypeScriptOptional]
    public ClosureLazy|InboxScrollScopesData $inboxScrollScopes {
        get => Lazy::closure(fn () => InboxScrollScopesData::from(['registration' => 0, 'scopes' => []]));
    }

    /** @var ClosureLazy|list<PagePanelData> */
    #[Computed]
    public ClosureLazy|array $editorPanels {
        get => Lazy::closure(fn () => $this->children->panelsOf(self::class));
    }

    /**
     * @param  InertiaDeferred|list<ScriptExample>  $examples
     */
    public function __construct(
        #[Resolver(ScriptProfileResolver::class)]
        public readonly string $profile,
        #[Resolver(ProfileScriptResolver::class, live: LiveEvents::PAGE_CHANGES)]
        public readonly LiveProp|InertiaDeferred|ProfileScriptData $script,
        #[TypeScriptOptional]
        #[Resolver(ScriptExamplesResolver::class)]
        #[LiteralTypeScriptType('import("@generated/types/core").ScriptExample[]')]
        public readonly InertiaDeferred|array $examples,
        #[Resolver(ScriptTemplateChoicesResolver::class)]
        public readonly InertiaLazy|ScriptTemplateChoices $templates,
        #[Resolver(ScriptTestPanelResolver::class)]
        public readonly ClosureLazy|ScriptTestPanelData $tests,
        #[Hidden, FromContainer(ChildPageRegistry::class)]
        public readonly ChildPageRegistry $children,
        #[Hidden, FromContainer(LivePageProps::class)]
        public readonly LivePageProps $live,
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
     * The test panel, read again whenever a test run of the script changes.
     *
     * @return array<string, mixed>
     */
    public function with(): array
    {
        return [
            ...$this->propertiesWithPanels(),
            'tests' => $this->live->readOn(PageData::ScriptTests, fn () => $this->tests),
        ];
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }

    /** @return array<string, mixed> */
    private function propertiesWithPanels(): array
    {
        $base = parent::with();
        $panels = $this->children->panelPropertiesOf(self::class);

        return [...$base, ...$panels];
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
