<?php

declare(strict_types=1);

namespace App\Http\Pages\ProfileScript;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Contracts\LivePageProps;
use App\Http\Enums\PageData;
use App\Http\Pages\PageObject;
use App\Http\Pages\ProfileScript\Resolvers\ProfileScriptResolver;
use App\Http\Pages\ProfileScript\Resolvers\ScriptEditorConversationResolver;
use App\Http\Pages\ProfileScript\Resolvers\ScriptEditorPanelResolver;
use App\Http\Pages\ProfileScript\Resolvers\ScriptProfileKeyResolver;
use App\Http\Pages\ProfileScript\Resolvers\ScriptTestPanelResolver;
use App\Profiles\Data\ProfileScriptData;
use App\Scripts\Data\ScriptTestPanelData;
use Inertia\OptionalProp;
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

    public readonly string $cleanLabel;

    public readonly string $problemsLabel;

    public function __construct(
        #[Resolver(ScriptProfileKeyResolver::class)]
        public readonly string $profile,
        #[Resolver(ProfileScriptResolver::class)]
        public readonly ProfileScriptData $script,
        #[Resolver(ScriptTestPanelResolver::class)]
        public readonly ScriptTestPanelData $tests,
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
        $this->cleanLabel = 'No problems found.';
        $this->problemsLabel = 'problems.';
    }

    public function title(): string
    {
        return "Script for {$this->profile}";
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
