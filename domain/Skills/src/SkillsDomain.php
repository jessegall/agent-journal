<?php

declare(strict_types=1);

namespace Domain\Skills;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Publishing\Attributes\Publishes;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Updates\Events\UpdateChanged;
use App\Enums\Icon;
use App\Events\UserCreated;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Skills\Commands\BringBackSkill\BringBackSkillCommand;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\DraftSkill\DraftSkillCommand;
use Domain\Skills\Commands\KeepSkillText\KeepSkillTextCommand;
use Domain\Skills\Commands\PublishSkill\PublishSkillCommand;
use Domain\Skills\Commands\ReadSkills\ReadSkillsCommand;
use Domain\Skills\Commands\RecordSkillReading\RecordSkillReadingCommand;
use Domain\Skills\Commands\RemoveShippedSkill\RemoveShippedSkillCommand;
use Domain\Skills\Commands\ResetSkill\ResetSkillCommand;
use Domain\Skills\Commands\RestoreSkill\RestoreSkillCommand;
use Domain\Skills\Commands\TakeBackSkillReset\TakeBackSkillResetCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Events\SkillCreated;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Events\SkillPublished;
use Domain\Skills\Events\SkillRestored;
use Domain\Skills\Events\SkillShippedPartsChanged;
use Domain\Skills\Events\SkillTextKept;
use Domain\Skills\Events\SkillTextWritten;
use Domain\Skills\Events\SkillUpdated;
use Domain\Skills\Http\Pages\SkillCommentsPage;
use Domain\Skills\Http\Pages\SkillDetailsPage;
use Domain\Skills\Http\Pages\SkillHistoryPage;
use Domain\Skills\Http\Pages\SkillRevisionPage;
use Domain\Skills\Http\Pages\SkillShowPage;
use Domain\Skills\Http\Pages\SkillsIndexPage;
use Domain\Skills\Instructions\ReplacedSkillPreviewExtension;
use Domain\Skills\Jobs\WriteShippedSkills;
use Domain\Skills\Journal\JournalSkill;
use Domain\Skills\Listeners\AddShippedSkills;
use Domain\Skills\Listeners\MarkLoadedSkill;
use Domain\Skills\Listeners\ReadLoadedSkill;
use Domain\Skills\Marks\LoadedSkillMark;
use Domain\Skills\Marks\ReadSkillMark;
use Domain\Skills\Mcp\Tools\CreateSkillTool;
use Domain\Skills\Mcp\Tools\DeleteSkillTool;
use Domain\Skills\Mcp\Tools\IndexSkillsTool;
use Domain\Skills\Mcp\Tools\ReadSkillTool;
use Domain\Skills\Mcp\Tools\UpdateSkillTool;
use Domain\Skills\Models\Skill;
use Domain\Skills\Overview\SkillOverviewSection;
use Domain\Skills\Publishing\SkillFileSource;
use Domain\Skills\States\ReadSkillsState;
use Domain\Skills\States\SkillsRootState;
use Domain\Skills\Words\LookForSkillTriggers;
use Domain\Skills\Words\SkillMessageCue;
use Override;

/**
 * The Skills domain: instructions an agent reads before a kind of work: a name, when to read it, and its Markdown body.
 */
#[Publishes(
    SkillCreated::class,
    SkillPublished::class,
    SkillUpdated::class,
    SkillTextWritten::class,
    SkillRestored::class,
    SkillDeleted::class,
    SkillTextKept::class,
    SkillShippedPartsChanged::class,
)]
#[Registers(
    models: ['skill' => Skill::class],
    commands: [
        CreateSkillCommand::class,
        DraftSkillCommand::class,
        PublishSkillCommand::class,
        RestoreSkillCommand::class,
        ReadSkillsCommand::class,
        WriteShippedSkillCommand::class,
        RemoveShippedSkillCommand::class,
        RecordSkillReadingCommand::class,
        UpdateSkillCommand::class,
        DeleteSkillCommand::class,
        ResetSkillCommand::class,
        KeepSkillTextCommand::class,
        TakeBackSkillResetCommand::class,
        BringBackSkillCommand::class,
    ],
    tools: [
        IndexSkillsTool::class,
        CreateSkillTool::class,
        ReadSkillTool::class,
        UpdateSkillTool::class,
        DeleteSkillTool::class,
    ],
    states: [SkillsRootState::class, ReadSkillsState::class],
    pages: [
        SkillsIndexPage::class,
        SkillShowPage::class,
        SkillHistoryPage::class,
        SkillCommentsPage::class,
        SkillDetailsPage::class,
        SkillRevisionPage::class,
    ],
    extensions: [
        SkillOverviewSection::class,
        JournalSkill::class,
        ReadSkillMark::class,
        LoadedSkillMark::class,
        SkillFileSource::class,
        WriteShippedSkills::class,
        ReplacedSkillPreviewExtension::class,
        SkillMessageCue::class,
        LookForSkillTriggers::class,
    ],
)]
final readonly class SkillsDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('skills.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('skills.domain.description');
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
        return [
            HookCalled::class => [MarkLoadedSkill::class, ReadLoadedSkill::class],
            UserCreated::class => [AddShippedSkills::class],
            UpdateChanged::class => [AddShippedSkills::class],
        ];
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
                SkillsRootState::TOOL_USES_BEFORE_READING,
                __('skills.settings.label'),
                __('skills.settings.description'),
                5,
                __('skills.settings.unit'),
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'skills.index',
                __('skills.navigation.label'),
                Icon::Book,
                section: NavigationSection::Knowledge,
                position: 40,
                words: [__('skills.navigation.words')],
            ),
        );
    }
}
