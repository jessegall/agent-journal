<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\ExtensionProvider;
use App\Engine\Domains\Contracts\ScheduledJobProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Domains\ScheduledJob;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Chat\ChatDomain;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Notifications\NotificationsDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Scripts\Bindings\ProfileScriptBinding;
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
use Domain\Scripts\Dispatches\CreateMessageDispatch;
use Domain\Scripts\Dispatches\ReadMessageDispatch;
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
use Domain\Scripts\Mcp\Tools\ReadScriptLanguageTool;
use Domain\Scripts\Mcp\Tools\ReadScriptTool;
use Domain\Scripts\Mcp\Tools\UpdateScriptTool;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Pages\ChatScriptPage;
use Domain\Scripts\Recipients\AgentRecipient;
use Domain\Scripts\Recipients\UserRecipient;
use Domain\Scripts\Runs\ScriptCommandSource;
use Domain\Scripts\Scopes\AgentScope;
use Domain\Scripts\Scopes\AnyScope;
use Domain\Scripts\Scopes\MeScope;
use Domain\Scripts\Scopes\UserScope;
use Domain\Scripts\States\ScriptHooksState;
use Domain\Scripts\States\ScriptsRootState;
use Domain\Scripts\States\ScriptStopState;
use Domain\Scripts\Triggers\CreateMessageRequestedTrigger;
use Domain\Scripts\Triggers\MessageCreatedTrigger;
use Domain\Scripts\Triggers\MessageReadTrigger;
use Domain\Scripts\Triggers\PromptSubmittedTrigger;
use Domain\Scripts\Triggers\SessionEndedTrigger;
use Domain\Scripts\Triggers\SessionResumedTrigger;
use Domain\Scripts\Triggers\SessionStartedTrigger;
use Domain\Scripts\Triggers\StopRequestedTrigger;
use Domain\Scripts\Triggers\SubagentStartedTrigger;
use Domain\Scripts\Triggers\SubagentStoppedTrigger;
use Domain\Scripts\Triggers\ToolFinishedTrigger;
use Domain\Scripts\Triggers\ToolRequestedTrigger;
use Override;

/**
 * The Scripts domain: scripts in the script language, run for every agent's hooks and events.
 */
final readonly class ScriptsDomain implements Domain, ExtensionProvider, ScheduledJobProvider, ScreenProvider
{
    /**
     * The keywords of the language.
     */
    private const array KEYWORDS = [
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

    /**
     * What a condition of a script can check.
     */
    private const array CONDITIONS = [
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

    /**
     * What a script names of the domains the language is built on, and of Chat while it runs.
     */
    private const array NAMES = [
        SessionStartedTrigger::class,
        SessionResumedTrigger::class,
        PromptSubmittedTrigger::class,
        ToolRequestedTrigger::class,
        ToolFinishedTrigger::class,
        StopRequestedTrigger::class,
        SessionEndedTrigger::class,
        SubagentStartedTrigger::class,
        SubagentStoppedTrigger::class,
        MessageCreatedTrigger::class,
        MessageReadTrigger::class,
        CreateMessageRequestedTrigger::class,
        AgentScope::class,
        UserScope::class,
        MeScope::class,
        AnyScope::class,
        CreateMessageDispatch::class,
        ReadMessageDispatch::class,
        ChatScriptPage::class,
    ];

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
            required: [AgentsDomain::class, InboxesDomain::class, ActorsDomain::class],
            optional: [ProfilesDomain::class, ChatDomain::class, NotificationsDomain::class],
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
    public function tools(): array
    {
        return [
            CreateScriptTool::class,
            UpdateScriptTool::class,
            ReadScriptTool::class,
            ReadScriptLanguageTool::class,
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
        return [dirname(__DIR__).'/routes/web.php'];
    }

    #[Override]
    public function recordTypes(): array
    {
        return ['script' => Script::class];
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
        return [ScriptsRootState::class, ScriptHooksState::class, ScriptStopState::class];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('scripts.index', __('scripts.navigation.label'), Icon::Command, section: NavigationSection::Knowledge, position: 60),
        );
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
    public function scheduledJobs(): array
    {
        return [new ScheduledJob(CompileScriptsAgain::class, 1)];
    }

    #[Override]
    public function extensions(): array
    {
        return [
            ScriptCommandSource::class,
            AgentRecipient::class,
            UserRecipient::class,
            ProfileScriptBinding::class,
            ...self::KEYWORDS,
            ...self::CONDITIONS,
            ...self::NAMES,
        ];
    }
}
