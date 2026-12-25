<?php

declare(strict_types=1);

namespace Domain\Instructions;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Publishing\Attributes\Publishes;
use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Instructions\Commands\ApproveUserInstruction\ApproveUserInstructionCommand;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Commands\DeleteUserInstruction\DeleteUserInstructionCommand;
use Domain\Instructions\Commands\DraftUserInstruction\DraftUserInstructionCommand;
use Domain\Instructions\Commands\MoveUserInstruction\MoveUserInstructionCommand;
use Domain\Instructions\Commands\PublishUserInstruction\PublishUserInstructionCommand;
use Domain\Instructions\Commands\RefuseUserInstruction\RefuseUserInstructionCommand;
use Domain\Instructions\Commands\RestoreUserInstruction\RestoreUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Events\UserInstructionEvent;
use Domain\Instructions\Http\Pages\InstructionCommentsPage;
use Domain\Instructions\Http\Pages\InstructionDetailsPage;
use Domain\Instructions\Http\Pages\InstructionHistoryPage;
use Domain\Instructions\Http\Pages\InstructionRevisionPage;
use Domain\Instructions\Http\Pages\InstructionShowPage;
use Domain\Instructions\Http\Pages\InstructionsIndexPage;
use Domain\Instructions\Http\Pages\ShippedInstructionDetailsPage;
use Domain\Instructions\Http\Pages\ShippedInstructionShowPage;
use Domain\Instructions\Instructions\UserInstructionSource;
use Domain\Instructions\Mcp\Tools\CreateUserInstructionTool;
use Domain\Instructions\Mcp\Tools\DeleteUserInstructionTool;
use Domain\Instructions\Mcp\Tools\IndexInstructionsTool;
use Domain\Instructions\Mcp\Tools\UpdateUserInstructionTool;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Overview\InstructionOverviewSection;
use Override;

/**
 * Registers the Instructions domain: the pieces of instructions a user writes for every agent.
 */
#[Publishes(UserInstructionEvent::class)]
#[Registers(
    models: ['instruction' => UserInstruction::class],
    commands: [
        ApproveUserInstructionCommand::class,
        CreateUserInstructionCommand::class,
        DraftUserInstructionCommand::class,
        MoveUserInstructionCommand::class,
        PublishUserInstructionCommand::class,
        RefuseUserInstructionCommand::class,
        RestoreUserInstructionCommand::class,
        UpdateUserInstructionCommand::class,
        DeleteUserInstructionCommand::class,
    ],
    tools: [
        IndexInstructionsTool::class,
        CreateUserInstructionTool::class,
        UpdateUserInstructionTool::class,
        DeleteUserInstructionTool::class,
    ],
    pages: [
        InstructionsIndexPage::class,
        InstructionShowPage::class,
        InstructionHistoryPage::class,
        InstructionCommentsPage::class,
        InstructionDetailsPage::class,
        InstructionRevisionPage::class,
        ShippedInstructionShowPage::class,
        ShippedInstructionDetailsPage::class,
    ],
    extensions: [UserInstructionSource::class, InstructionOverviewSection::class],
)]
final readonly class InstructionsDomain implements Domain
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
            required: [InboxesDomain::class, AgentsDomain::class],
            optional: [CommentsDomain::class],
        );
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
    public function settings(): array
    {
        return [
            SettingDeclaration::switch(
                AutomaticPublishing::SETTING,
                __('instructions.settings.publish_automatically.label'),
                __('instructions.settings.publish_automatically.description'),
                SettingGroup::Domain,
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'instructions.index',
                __('instructions.navigation.label'),
                Icon::Journal,
                section: NavigationSection::Knowledge,
                position: 50,
            ),
        );
    }
}
