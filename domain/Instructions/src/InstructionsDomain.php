<?php

declare(strict_types=1);

namespace Domain\Instructions;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Instructions\Contracts\InstructionSourceProvider;
use App\Engine\Publishing\Contracts\PublishedChangeProvider;
use App\Engine\Publishing\Jobs\PublishAgentFilesAutomatically;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use App\Http\Actions\ActionDefinition;
use App\Http\Actions\Contracts\ActionMarkProvider;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Commands\DeleteUserInstruction\DeleteUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Events\UserInstructionCreated;
use Domain\Instructions\Events\UserInstructionDeleted;
use Domain\Instructions\Events\UserInstructionUpdated;
use Domain\Instructions\Http\Pages\InstructionShowPage;
use Domain\Instructions\Http\Pages\InstructionsIndexPage;
use Domain\Instructions\Http\Pages\ShippedInstructionShowPage;
use Domain\Instructions\Instructions\UserInstructionSource;
use Domain\Instructions\Mcp\Tools\CreateUserInstructionTool;
use Domain\Instructions\Mcp\Tools\DeleteUserInstructionTool;
use Domain\Instructions\Mcp\Tools\UpdateUserInstructionTool;
use Domain\Instructions\Models\UserInstruction;
use Override;

/**
 * Registers the Instructions domain: the pieces of instructions a user writes for every agent.
 */
final readonly class InstructionsDomain implements ActionMarkProvider, Domain, InstructionSourceProvider, PublishedChangeProvider, ScreenProvider
{
    #[Override]
    public function title(): string
    {
        return __('instructions.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('instructions.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                ActorsDomain::class,
                AgentsDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return InstructionsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateUserInstructionCommand::class,
            UpdateUserInstructionCommand::class,
            DeleteUserInstructionCommand::class,
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('instructions.mark.request'), Icon::Journal);

        return [
            new ActionDefinition('instructions', MarkStep::Request, $line, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            CreateUserInstructionTool::class,
            UpdateUserInstructionTool::class,
            DeleteUserInstructionTool::class,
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
    public function screens(): array
    {
        return [
            InstructionsIndexPage::class,
            InstructionShowPage::class,
            ShippedInstructionShowPage::class,
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'instruction' => UserInstruction::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new InstructionSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::switch(
                PublishAgentFilesAutomatically::AUTOMATIC,
                __('instructions.settings.publish_automatically.label'),
                __('instructions.settings.publish_automatically.description'),
                SettingGroup::Domain,
                false,
                true,
            ),
        ];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('instructions.index', __('instructions.navigation.label'), Icon::Journal, section: NavigationSection::Knowledge, position: 50));
    }

    #[Override]
    public function instructionSources(): array
    {
        return [
            UserInstructionSource::class,
        ];
    }

    #[Override]
    public function publishedChangeEvents(): array
    {
        return [
            UserInstructionCreated::class,
            UserInstructionUpdated::class,
            UserInstructionDeleted::class,
        ];
    }
}
