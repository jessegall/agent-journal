<?php

declare(strict_types=1);

namespace Domain\Scripts\Providers;

use App\Access\Contracts\GrantRegistry;
use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Models\Agent;
use App\Agents\Policies\AgentPolicy;
use App\Domains\DomainRegistry;
use App\Domains\DomainServiceSelection;
use App\Domains\ScriptClassRegistry;
use App\Inboxes\Models\Inbox;
use App\Shell\Enums\SyntaxForm;
use App\States\Contracts\ScriptMomentRunner;
use App\States\NoScriptMomentRunner;
use Domain\Scripts\Contracts\ScriptChecker as ScriptCheckerContract;
use Domain\Scripts\Contracts\ScriptCompilation as ScriptCompilationContract;
use Domain\Scripts\Contracts\ScriptKeywordRegistry as ScriptKeywordRegistryContract;
use Domain\Scripts\Contracts\ScriptObjectRegistry as ScriptObjectRegistryContract;
use Domain\Scripts\Contracts\ScriptRevisionStatus;
use Domain\Scripts\Contracts\SessionScriptReader;
use Domain\Scripts\Dtos\ScriptKeywordDefinition;
use Domain\Scripts\Jobs\StopIdleScriptEditor;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\Providers\Support\ScriptDefinitionsBootstrapper;
use Domain\Scripts\ScriptsDomain;
use Domain\Scripts\Support\EmptySessionScriptReader;
use Domain\Scripts\Support\Keywords\CheckKeyword;
use Domain\Scripts\Support\Keywords\ConditionalKeyword;
use Domain\Scripts\Support\Keywords\DispatchKeyword;
use Domain\Scripts\Support\Keywords\RunKeyword;
use Domain\Scripts\Support\Keywords\ScriptTrigger;
use Domain\Scripts\Support\Keywords\YieldKeyword;
use Domain\Scripts\Support\Objects\WorkspaceScriptObject;
use Domain\Scripts\Support\ScriptChecker;
use Domain\Scripts\Support\ScriptCompilation;
use Domain\Scripts\Support\ScriptEditorInboxReader;
use Domain\Scripts\Support\ScriptKeywordRegistry;
use Domain\Scripts\Support\ScriptMomentExecution;
use Domain\Scripts\Support\ScriptObjectRegistry;
use Domain\Scripts\Support\UnretiredScriptStatus;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\ServiceProvider;

final class ScriptsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ScriptObjectRegistry::class);
        $this->app->singleton(ScriptKeywordRegistry::class);
        $this->app->alias(ScriptObjectRegistry::class, ScriptObjectRegistryContract::class);
        $this->app->alias(ScriptKeywordRegistry::class, ScriptKeywordRegistryContract::class);
        $this->app->bind(ScriptCompilationContract::class, ScriptCompilation::class);
        $this->app->bind(ScriptCheckerContract::class, ScriptChecker::class);
        $this->registerRuntime();
    }

    private function registerRuntime(): void
    {
        $this->registerEditorRelations();
        $this->app->bind(ScriptMomentRunner::class, static fn (Container $app) => $app->make(DomainServiceSelection::class)
            ->choose(ScriptsDomain::class, ScriptMomentExecution::class, NoScriptMomentRunner::class));

        $this->app->bind(EditorInboxReader::class, ScriptEditorInboxReader::class);
        $this->app->bindIf(SessionScriptReader::class, EmptySessionScriptReader::class);
        $this->app->bindIf(ScriptRevisionStatus::class, UnretiredScriptStatus::class);
        $this->callAfterResolving(Schedule::class, $this->scheduleIdleEditors(...));
    }

    public function boot(
        ScriptClassRegistry $classes,
        ScriptObjectRegistry $objects,
        ScriptKeywordRegistry $keywords,
        GrantRegistry $grants,
        DomainRegistry $domains,
        ScriptDefinitionsBootstrapper $definitions,
    ): void {
        $classes->exposeCoreClasses();
        $grants->allowAccesses('idle script editor', AgentPolicy::class, AgentPolicy::AGENT_ACCESSES);
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');
        $objects->register(WorkspaceScriptObject::class);
        $this->registerScriptKeywords($keywords);
        $this->registerDomainDefinitions($domains, $definitions);
    }

    private function registerEditorRelations(): void
    {
        Inbox::resolveRelationUsing(
            'scriptEditor',
            static fn (Inbox $inbox) => $inbox->hasOne(ScriptEditorBinding::class, 'chat_id')->acrossActors(),
        );

        Agent::resolveRelationUsing(
            'scriptEditorBindings',
            static fn (Agent $agent) => self::editorBindings($agent),
        );

        Agent::resolveRelationUsing(
            'currentScriptEditorBinding',
            static fn (Agent $agent) => self::editorBindings($agent)->one()->current(),
        );
    }

    /** @return HasMany<ScriptEditorBinding, Agent> */
    private static function editorBindings(Agent $agent): HasMany
    {
        return $agent->hasMany(ScriptEditorBinding::class, 'actor_id')
            ->acrossActors()
            ->where('actor_type', Agent::storedType());
    }

    private function registerDomainDefinitions(DomainRegistry $domains, ScriptDefinitionsBootstrapper $definitions): void
    {
        foreach ($domains->all() as $domain) {
            $definitions($domain);
        }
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
