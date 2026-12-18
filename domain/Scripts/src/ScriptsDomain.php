<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\ScheduledJobProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Domains\ScheduledJob;
use App\Engine\Scripting\Contracts\ScriptComparisonProvider;
use App\Engine\Scripting\Contracts\ScriptKeywordProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Actions\ActionDefinition;
use App\Http\Actions\Contracts\ActionMarkProvider;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Scripts\Commands\CompileScript\CompileScriptCommand;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\CreateScriptTestRun\CreateScriptTestRunCommand;
use Domain\Scripts\Commands\DeleteActorScriptStoreValues\DeleteActorScriptStoreValuesCommand;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Commands\DeleteScriptStoreValue\DeleteScriptStoreValueCommand;
use Domain\Scripts\Commands\DeleteScriptStoreValues\DeleteScriptStoreValuesCommand;
use Domain\Scripts\Commands\OpenScriptPage\OpenScriptPageCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Comparisons\AtLeastComparison;
use Domain\Scripts\Comparisons\AtMostComparison;
use Domain\Scripts\Comparisons\ContainmentComparison;
use Domain\Scripts\Comparisons\EmptyValuePredicate;
use Domain\Scripts\Comparisons\EqualityComparison;
use Domain\Scripts\Comparisons\FilledValuePredicate;
use Domain\Scripts\Comparisons\GreaterThanComparison;
use Domain\Scripts\Comparisons\InequalityComparison;
use Domain\Scripts\Comparisons\LessThanComparison;
use Domain\Scripts\Comparisons\MembershipComparison;
use Domain\Scripts\Comparisons\PrefixComparison;
use Domain\Scripts\Comparisons\SuffixComparison;
use Domain\Scripts\Http\Pages\AgentStorePage;
use Domain\Scripts\Http\Pages\ProfileScriptsPage;
use Domain\Scripts\Http\Pages\ScriptChatPage;
use Domain\Scripts\Http\Pages\ScriptChatStartPage;
use Domain\Scripts\Http\Pages\ScriptCompilationPage;
use Domain\Scripts\Http\Pages\ScriptFlowPage;
use Domain\Scripts\Http\Pages\ScriptsIndexPage;
use Domain\Scripts\Http\Pages\ScriptStorePage;
use Domain\Scripts\Http\Pages\ScriptTestPage;
use Domain\Scripts\Http\Pages\ScriptVersionsPage;
use Domain\Scripts\Http\Pages\UserStorePage;
use Domain\Scripts\Jobs\CompileScriptsAgain;
use Domain\Scripts\Keywords\ActorStoreKeyword;
use Domain\Scripts\Keywords\ClearKeyword;
use Domain\Scripts\Keywords\DenyKeyword;
use Domain\Scripts\Keywords\DispatchKeyword;
use Domain\Scripts\Keywords\ForEachKeyword;
use Domain\Scripts\Keywords\GlobalScopeKeyword;
use Domain\Scripts\Keywords\GlobalStoreKeyword;
use Domain\Scripts\Keywords\IfKeyword;
use Domain\Scripts\Keywords\LocalScopeKeyword;
use Domain\Scripts\Keywords\LocalStoreKeyword;
use Domain\Scripts\Keywords\OnKeyword;
use Domain\Scripts\Keywords\RedirectKeyword;
use Domain\Scripts\Keywords\RequireKeyword;
use Domain\Scripts\Keywords\SendKeyword;
use Domain\Scripts\Keywords\SetKeyword;
use Domain\Scripts\Keywords\StopKeyword;
use Domain\Scripts\Keywords\UseKeyword;
use Domain\Scripts\Keywords\VarKeyword;
use Domain\Scripts\Mcp\Tools\CreateScriptTestRunTool;
use Domain\Scripts\Mcp\Tools\CreateScriptTool;
use Domain\Scripts\Mcp\Tools\DeleteScriptTool;
use Domain\Scripts\Mcp\Tools\ReadScriptTool;
use Domain\Scripts\Mcp\Tools\UpdateScriptTool;
use Domain\Scripts\Models\Script;
use Domain\Scripts\States\ScriptHooksState;
use Domain\Scripts\States\ScriptsRootState;
use Domain\Scripts\States\ScriptStopState;
use Override;

/**
 * The Scripts domain: scripts in the script language, run for every agent's hooks and events.
 */
final readonly class ScriptsDomain implements ActionMarkProvider, Domain, ScheduledJobProvider, ScreenProvider, ScriptComparisonProvider, ScriptKeywordProvider
{
    #[Override]
    public function title(): string
    {
        return __('scripts.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('scripts.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                AgentsDomain::class,
                InboxesDomain::class,
            ],
            optional: [
                ProfilesDomain::class,
                ChatDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return ScriptsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateScriptCommand::class,
            UpdateScriptCommand::class,
            CreateScriptTestRunCommand::class,
            DeleteScriptCommand::class,
            CompileScriptCommand::class,
            SetScriptStoreValueCommand::class,
            DeleteScriptStoreValueCommand::class,
            DeleteScriptStoreValuesCommand::class,
            DeleteActorScriptStoreValuesCommand::class,
            OpenScriptPageCommand::class,
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('scripts.mark.request'), Icon::Command);

        return [
            new ActionDefinition('scripts', MarkStep::Request, $line, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            CreateScriptTool::class,
            UpdateScriptTool::class,
            ReadScriptTool::class,
            DeleteScriptTool::class,
            CreateScriptTestRunTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'script' => Script::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new ScriptSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [
            ScriptsRootState::class,
            ScriptHooksState::class,
            ScriptStopState::class,
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('scripts.index', __('scripts.navigation.label'), Icon::Command, section: NavigationSection::Knowledge, position: 60));
    }

    #[Override]
    public function screens(): array
    {
        return [
            ScriptsIndexPage::class,
            ScriptCompilationPage::class,
            ScriptFlowPage::class,
            ScriptTestPage::class,
            ScriptStorePage::class,
            ScriptChatStartPage::class,
            ScriptChatPage::class,
            ScriptVersionsPage::class,
            AgentStorePage::class,
            ProfileScriptsPage::class,
            UserStorePage::class,
        ];
    }

    #[Override]
    public function scriptKeywords(): array
    {
        return [
            UseKeyword::class,
            GlobalScopeKeyword::class,
            LocalScopeKeyword::class,
            OnKeyword::class,
            IfKeyword::class,
            SendKeyword::class,
            RedirectKeyword::class,
            DenyKeyword::class,
            StopKeyword::class,
            RequireKeyword::class,
            DispatchKeyword::class,
            VarKeyword::class,
            ForEachKeyword::class,
            LocalStoreKeyword::class,
            ActorStoreKeyword::class,
            GlobalStoreKeyword::class,
            SetKeyword::class,
            ClearKeyword::class,
        ];
    }

    #[Override]
    public function scriptComparisons(): array
    {
        return [
            EqualityComparison::class,
            InequalityComparison::class,
            EmptyValuePredicate::class,
            FilledValuePredicate::class,
            MembershipComparison::class,
            ContainmentComparison::class,
            PrefixComparison::class,
            SuffixComparison::class,
            GreaterThanComparison::class,
            AtLeastComparison::class,
            LessThanComparison::class,
            AtMostComparison::class,
        ];
    }

    #[Override]
    public function scheduledJobs(): array
    {
        return [
            ScheduledJob::from(['job' => CompileScriptsAgain::class, 'minutes' => 1]),
        ];
    }
}
