<?php

declare(strict_types=1);

namespace Domain\Scripts\Providers;

use App\Domains\ScriptClassRegistry;
use App\Agents\Contracts\EditorConversations;
use App\Agents\Models\Agent;
use App\Inboxes\Models\Inbox;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\ScriptEditorConversations;
use App\Access\Contracts\GrantRegistry;
use App\Agents\Policies\AgentPolicy;
use Illuminate\Console\Scheduling\Schedule;
use Domain\Scripts\Contracts\ScriptChecker as ScriptCheckerContract;
use Domain\Scripts\Contracts\ScriptCompilation as ScriptCompilationContract;
use Domain\Scripts\Contracts\ScriptKeywordRegistry as ScriptKeywordRegistryContract;
use Domain\Scripts\Contracts\ScriptObjectRegistry as ScriptObjectRegistryContract;
use Domain\Scripts\Contracts\ScriptRevisionStatus;
use Domain\Scripts\Contracts\SessionScripts;
use Domain\Scripts\EmptySessionScripts;
use Domain\Scripts\UnretiredScriptRevisions;
use Domain\Scripts\Dtos\ScriptKeywordDefinition;
use Domain\Scripts\Keywords\CheckKeyword;
use Domain\Scripts\Keywords\ConditionalKeyword;
use Domain\Scripts\Keywords\DispatchKeyword;
use Domain\Scripts\Keywords\RunKeyword;
use Domain\Scripts\Keywords\ScriptTrigger;
use Domain\Scripts\Keywords\YieldKeyword;
use Domain\Scripts\Jobs\StopIdleScriptEditor;
use Domain\Scripts\ScriptChecker;
use Domain\Scripts\ScriptCompilation;
use Domain\Scripts\ScriptKeywordRegistry;
use Domain\Scripts\ScriptObjectRegistry;
use App\Shell\Enums\SyntaxForm;
use Domain\Scripts\Objects\WorkspaceScriptObject;
use Domain\Scripts\ScriptMomentExecution;
use App\States\Contracts\ScriptMoments;
use Illuminate\Support\ServiceProvider;

final class ScriptsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ScriptObjectRegistry::class);
        $this->app->singleton(ScriptKeywordRegistry::class);
        $this->app->alias(ScriptObjectRegistry::class, ScriptObjectRegistryContract::class);
        $this->app->alias(ScriptKeywordRegistry::class, ScriptKeywordRegistryContract::class);
        // The implementation belongs to a higher area; a Bind attribute here would create a reverse dependency.
        $this->app->bind(ScriptCompilationContract::class, ScriptCompilation::class);
        $this->app->bind(ScriptCheckerContract::class, ScriptChecker::class);
        $this->app->bind(ScriptMoments::class, ScriptMomentExecution::class);
        $this->app->bind(EditorConversations::class, ScriptEditorConversations::class);
        $this->app->bindIf(SessionScripts::class, EmptySessionScripts::class);
        $this->app->bindIf(ScriptRevisionStatus::class, UnretiredScriptRevisions::class);
        $this->callAfterResolving(Schedule::class, $this->scheduleIdleEditors(...));
    }

    public function boot(
        ScriptClassRegistry $scriptClasses,
        ScriptObjectRegistry $objects,
        ScriptKeywordRegistry $keywords,
        GrantRegistry $grants,
    ): void {
        $scriptClasses->exposeCoreClasses();
        Inbox::resolveRelationUsing('scriptEditor', static fn (Inbox $inbox) => $inbox->hasOne(ScriptEditorBinding::class, 'chat_id'));
        Agent::resolveRelationUsing('scriptEditorBindings', static fn (Agent $agent) => $agent->hasMany(ScriptEditorBinding::class));
        $grants->allowAccesses('idle script editor', AgentPolicy::class, AgentPolicy::AGENT_ACCESSES);
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');

        $objects->register(WorkspaceScriptObject::class);
        $this->registerScriptKeywords($keywords);
    }

    private function scheduleIdleEditors(Schedule $schedule): void
    {
        $schedule->call(StopIdleScriptEditor::recoverMissed(...))->everyMinute();
    }

    private function registerScriptKeywords(ScriptKeywordRegistry $keywords): void
    {
        $keywords->register(ScriptKeywordDefinition::structure('ON', SyntaxForm::Handler, 'Open a trigger handler.'));

        $keywords->register(
            ScriptKeywordDefinition::structure('ELSE', SyntaxForm::ElseBlock, 'Open the other branch.'),
        );

        $keywords->register(ScriptKeywordDefinition::structure('END', SyntaxForm::EndBlock, 'Close the block.'));
        $keywords->register(ScriptKeywordDefinition::trigger('STOP', ScriptTrigger::class));
        $keywords->register(ScriptKeywordDefinition::negation());
        $keywords->register(RunKeyword::definition());
        $keywords->register(DispatchKeyword::definition());
        $keywords->register(CheckKeyword::definition());
        $keywords->register(ConditionalKeyword::definition());
        $keywords->register(YieldKeyword::definition());
    }
}
