<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Options\Some;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use App\Http\Actions\ActionDefinition;
use App\Http\Actions\Contracts\ActionMarkProvider;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Pages\Contracts\RecordCardProvider;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Chat\ChatDomain;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Commands\FadeMemories\FadeMemoriesCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Http\MemoryCard;
use Domain\Memory\Http\Pages\MemoryIndexPage;
use Domain\Memory\Http\Pages\MemoryShowPage;
use Domain\Memory\Jobs\MarkMemory;
use Domain\Memory\Marks\MemoryDialog;
use Domain\Memory\Mcp\Tools\CreateMemoryTool;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\Mcp\Tools\IndexMemoriesTool;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Memory\Mcp\Tools\WeighMemoriesTool;
use Domain\Memory\Models\Memory;
use Domain\Memory\States\MemoryMarksState;
use Domain\Memory\States\MemoryRootState;
use Domain\Memory\States\MemoryWorkState;
use Domain\Memory\States\WeighMemoriesState;
use Override;

/**
 * The Memory domain: text an agent needs after its context is compacted, kept while its weight lasts.
 */
final readonly class MemoryDomain implements ActionMarkProvider, Domain, RecordCardProvider, ScreenProvider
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
            required: [
                AgentsDomain::class,
                ActorsDomain::class,
            ],
            optional: [
                ChatDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return MemoryApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateMemoryCommand::class,
            UpdateMemoryCommand::class,
            DeleteMemoryCommand::class,
            WeighMemoriesCommand::class,
            FadeMemoriesCommand::class,
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $previewLine = new MarkPreview(__('memory.mark.request'), Icon::Bulb);
        $savedLine = new MarkPreview(__('memory.mark.saved'), Icon::Bulb);
        $editedLine = new MarkPreview(__('memory.mark.edited'), Icon::Bulb);
        $weighedLine = new MarkPreview(__('memory.mark.weighed'), Icon::Bulb);

        return [
            new ActionDefinition('memory', MarkStep::Request, $previewLine, isDefault: true),
            new ActionDefinition(
                MarkMemory::SAVED,
                MarkStep::Completed,
                $savedLine,
                [
                    CreateMemoryTool::class,
                ],
                writer: new Some(MarkMemory::class),
                dialog: new Some(MemoryDialog::class),
            ),
            new ActionDefinition(
                MarkMemory::EDITED,
                MarkStep::Completed,
                $editedLine,
                [
                    UpdateMemoryTool::class,
                ],
                writer: new Some(MarkMemory::class),
                dialog: new Some(MemoryDialog::class),
            ),
            new ActionDefinition(
                MarkMemory::WEIGHED,
                MarkStep::Completed,
                $weighedLine,
                [
                    WeighMemoriesTool::class,
                ],
                writer: new Some(MarkMemory::class),
            ),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            IndexMemoriesTool::class,
            CreateMemoryTool::class,
            UpdateMemoryTool::class,
            DeleteMemoryTool::class,
            WeighMemoriesTool::class,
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
        return [];
    }

    #[Override]
    public function screens(): array
    {
        return [
            MemoryIndexPage::class,
            MemoryShowPage::class,
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'memory' => Memory::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new MemorySearch();
    }

    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::number(
                MemoryRootState::SESSION_START_MEMORY_LIMIT,
                __('memory.settings.label.memories_shown_to'),
                __('memory.settings.description.memories_shown_to'),
                SettingGroup::Domain,
                20,
                __('memory.settings.unit.memories'),
            ),
            SettingDeclaration::number(
                MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED,
                __('memory.settings.label.tool_uses_before'),
                __('memory.settings.description.tool_uses_before'),
                SettingGroup::Domain,
                10,
                __('memory.settings.unit.steps'),
            ),
            SettingDeclaration::list(
                MemoryRootState::WEIGH_AT_CONTEXT_PERCENTS,
                __('memory.settings.label.context_percents_at'),
                __('memory.settings.description.context_percents_at'),
                SettingGroup::Domain,
                [
                    50,
                    80,
                    90,
                ],
                __('memory.settings.unit.percent_full'),
            ),
        ];
    }

    #[Override]
    public function states(): array
    {
        return [
            MemoryRootState::class,
            MemoryMarksState::class,
            MemoryWorkState::class,
            WeighMemoriesState::class,
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }

    #[Override]
    public function recordCards(): array
    {
        return [
            MemoryCard::class,
        ];
    }
}
