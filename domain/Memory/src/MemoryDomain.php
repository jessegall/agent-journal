<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Engine\Domains\Attributes\HelpIcon;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\DeleteAgentMemories\DeleteAgentMemoriesCommand;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Commands\FadeMemories\FadeMemoriesCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Http\ChatMemorySource;
use Domain\Memory\Http\MemoryCard;
use Domain\Memory\Http\MemoryPanelItemSource;
use Domain\Memory\Http\Pages\ChatMemoriesPage;
use Domain\Memory\Http\Pages\ChatMemoryPage;
use Domain\Memory\Http\Pages\MemoryIndexPage;
use Domain\Memory\Http\Pages\MemoryShowPage;
use Domain\Memory\Listeners\DeleteMemoriesOfDeletedAgent;
use Domain\Memory\Marks\DeletedMemoryMark;
use Domain\Memory\Marks\EditedMemoryMark;
use Domain\Memory\Marks\FadedMemoriesMark;
use Domain\Memory\Marks\SavedMemoryMark;
use Domain\Memory\Marks\WeighedMemoriesMark;
use Domain\Memory\Mcp\Tools\CreateMemoryTool;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\Mcp\Tools\IndexMemoriesTool;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Memory\Mcp\Tools\WeighMemoriesTool;
use Domain\Memory\Models\Memory;
use Domain\Memory\Overview\MemoryOverviewSection;
use Domain\Memory\States\MemoryMarksState;
use Domain\Memory\States\MemoryRootState;
use Domain\Memory\States\MemoryWorkState;
use Domain\Memory\States\WeighMemoriesState;
use Override;

/**
 * The Memory domain: text an agent needs after its context is compacted, kept while its weight lasts.
 */
#[HelpIcon(Icon::Bulb)]
#[Registers(
    models: ['memory' => Memory::class],
    commands: [
        CreateMemoryCommand::class,
        UpdateMemoryCommand::class,
        DeleteMemoryCommand::class,
        DeleteAgentMemoriesCommand::class,
        WeighMemoriesCommand::class,
        FadeMemoriesCommand::class,
    ],
    tools: [
        IndexMemoriesTool::class,
        CreateMemoryTool::class,
        UpdateMemoryTool::class,
        DeleteMemoryTool::class,
        WeighMemoriesTool::class,
    ],
    states: [MemoryRootState::class, MemoryMarksState::class, MemoryWorkState::class, WeighMemoriesState::class],
    pages: [MemoryIndexPage::class, MemoryShowPage::class, ChatMemoriesPage::class, ChatMemoryPage::class],
    extensions: [
        MemoryOverviewSection::class,
        EditedMemoryMark::class,
        SavedMemoryMark::class,
        WeighedMemoriesMark::class,
        DeletedMemoryMark::class,
        FadedMemoriesMark::class,
        MemoryCard::class,
        ChatMemorySource::class,
        MemoryPanelItemSource::class,
    ],
)]
final readonly class MemoryDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('memory.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('memory.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class, AgentsDomain::class],
            optional: [ChatDomain::class, CommentsDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [AgentDeleted::class => [DeleteMemoriesOfDeletedAgent::class]];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::number(
                MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED,
                __('memory.settings.label.tool_uses_before'),
                __('memory.settings.description.tool_uses_before'),
                40,
                __('memory.settings.unit.steps'),
            ),
            SettingDeclaration::list(
                MemoryRootState::WEIGH_AT_CONTEXT_PERCENTS,
                __('memory.settings.label.context_percents_at'),
                __('memory.settings.description.context_percents_at'),
                SettingGroup::Domain,
                [50, 80, 90],
                __('memory.settings.unit.percent_full'),
            ),
            SettingDeclaration::number(
                MemoryRootState::TOKENS_BETWEEN_MARKS,
                __('memory.settings.label.tokens_between_marks'),
                __('memory.settings.description.tokens_between_marks'),
                60_000,
                __('memory.settings.unit.tokens'),
            ),
            SettingDeclaration::number(
                MemoryRootState::PERMANENT_REVIEW_FROM,
                __('memory.settings.label.permanent_review_from'),
                __('memory.settings.description.permanent_review_from'),
                10,
                __('memory.settings.unit.memories'),
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
