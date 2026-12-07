<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domains\ScriptClassRegistry;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Events\MessageRead;
use App\Processes\Events\ProcessOutputNumbered;
use App\Projects\Events\ProjectFolderPrepared;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Processes\Contracts\StopPlanner;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Scripts\Contracts\ScriptChecker as ScriptCheckerContract;
use App\Scripts\Contracts\ScriptCompilation as ScriptCompilationContract;
use App\Scripts\Contracts\ScriptKeywordRegistry as ScriptKeywordRegistryContract;
use App\Scripts\Contracts\ScriptObjectRegistry as ScriptObjectRegistryContract;
use App\Scripts\Dtos\ScriptKeywordDefinition;
use App\Scripts\Keywords\CheckKeyword;
use App\Scripts\Keywords\ConditionalKeyword;
use App\Scripts\Keywords\DispatchKeyword;
use App\Scripts\Keywords\RunKeyword;
use App\Scripts\Keywords\ScriptTrigger;
use App\Scripts\Keywords\YieldKeyword;
use App\Scripts\Policies\ScriptTemplatePolicy;
use App\Scripts\ScriptChecker;
use App\Scripts\ScriptCompilation;
use App\Scripts\ScriptKeywordRegistry;
use App\Scripts\ScriptObjectRegistry;
use App\Scripts\ScriptStopPreparation;
use App\Shell\Enums\SyntaxForm;
use Domain\Scripts\Objects\WorkspaceScriptObject;
use App\Scripts\ScriptMomentExecution;
use App\States\Contracts\ScriptMoments;
use Illuminate\Support\ServiceProvider;

final class ScriptsServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->app->singleton(ScriptObjectRegistry::class);
        $this->app->singleton(ScriptKeywordRegistry::class);
        $this->app->alias(ScriptObjectRegistry::class, ScriptObjectRegistryContract::class);
        $this->app->alias(ScriptKeywordRegistry::class, ScriptKeywordRegistryContract::class);
        // The implementation belongs to a higher area; a Bind attribute here would create a reverse dependency.
        $this->app->bind(ScriptCompilationContract::class, ScriptCompilation::class);
        $this->app->bind(ScriptCheckerContract::class, ScriptChecker::class);
        $this->app->bind(StopPlanner::class, ScriptStopPreparation::class);
        $this->app->bind(ScriptMoments::class, ScriptMomentExecution::class);
    }

    public function boot(
        ScriptClassRegistry $scriptClasses,
        ScriptObjectRegistry $objects,
        ScriptKeywordRegistry $keywords,
        PolicyCatalogue $policies,
    ): void {
        $scriptClasses->register(
            SendMessageCommand::class,
            MessageRead::class,
            ProcessOutputNumbered::class,
            ProjectFolderPrepared::class,
        );

        $policies->register('Core', new PolicyDefinition(
            ScriptTemplatePolicy::class,
            [AccessType::Create, AccessType::Edit, AccessType::Delete],
        ));

        $this->loadCoreRoutes('scripts/agent.php');
        $this->loadCoreRoutes('scripts/web.php');

        $objects->register(WorkspaceScriptObject::class);
        $this->registerScriptKeywords($keywords);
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
