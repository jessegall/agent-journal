<?php

declare(strict_types=1);

namespace Domain\Skills;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Instructions\Contracts\InstructionSourceProvider;
use App\Engine\Options\Some;
use App\Engine\Publishing\Contracts\AgentFileSourceProvider;
use App\Engine\Publishing\Contracts\PublishedChangeProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use App\Http\Actions\ActionDefinition;
use App\Http\Actions\Contracts\ActionMarkProvider;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Pages\Contracts\InstructionPreviewExtensionProvider;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Chat\ChatDomain;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Domain\Skills\Commands\RecordSkillReading\RecordSkillReadingCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Events\SkillCreated;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Events\SkillUpdated;
use Domain\Skills\Http\Pages\SkillShowPage;
use Domain\Skills\Http\Pages\SkillsIndexPage;
use Domain\Skills\Instructions\ReplacedSkillPreviewExtension;
use Domain\Skills\Instructions\SkillsInstructionSource;
use Domain\Skills\Jobs\MarkSkillRead;
use Domain\Skills\Marks\SkillDialog;
use Domain\Skills\Mcp\Tools\CreateSkillTool;
use Domain\Skills\Mcp\Tools\DeleteSkillTool;
use Domain\Skills\Mcp\Tools\IndexSkillsTool;
use Domain\Skills\Mcp\Tools\ReadSkillTool;
use Domain\Skills\Mcp\Tools\UpdateSkillTool;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\SkillFileSource;
use Domain\Skills\States\ReadSkillsState;
use Domain\Skills\States\SkillsRootState;
use Override;

/**
 * The Skills domain: instructions an agent reads before a kind of work: a name, when to read it, and its Markdown body.
 */
final readonly class SkillsDomain implements ActionMarkProvider, AgentFileSourceProvider, Domain, InstructionPreviewExtensionProvider, InstructionSourceProvider, PublishedChangeProvider, ScreenProvider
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
            required: [
                ActorsDomain::class,
                AgentsDomain::class,
            ],
            optional: [
                ChatDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return SkillsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateSkillCommand::class,
            ReadSkillCommand::class,
            RecordSkillReadingCommand::class,
            UpdateSkillCommand::class,
            DeleteSkillCommand::class,
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $previewLine = new MarkPreview(__('skills.mark.request'), Icon::Book);
        $readLine = new MarkPreview(__('skills.mark.read'), Icon::Book);

        return [
            new ActionDefinition('skills', MarkStep::Request, $previewLine, isDefault: true),
            new ActionDefinition(
                MarkSkillRead::KEY,
                MarkStep::Completed,
                $readLine,
                [
                    ReadSkillTool::class,
                ],
                writer: new Some(MarkSkillRead::class),
                dialog: new Some(SkillDialog::class),
            ),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            IndexSkillsTool::class,
            CreateSkillTool::class,
            ReadSkillTool::class,
            UpdateSkillTool::class,
            DeleteSkillTool::class,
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
            SkillsIndexPage::class,
            SkillShowPage::class,
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'skill' => Skill::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new SkillSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::number(
                SkillsRootState::TOOL_USES_BEFORE_READING,
                __('skills.settings.label'),
                __('skills.settings.description'),
                SettingGroup::Domain,
                3,
                __('skills.settings.unit'),
            ),
        ];
    }

    #[Override]
    public function states(): array
    {
        return [
            SkillsRootState::class,
            ReadSkillsState::class,
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('skills.index', __('skills.navigation.label'), Icon::Book, section: NavigationSection::Knowledge, position: 40));
    }

    #[Override]
    public function agentFileSources(): array
    {
        return [
            SkillFileSource::class,
        ];
    }

    #[Override]
    public function instructionPreviewExtensions(): array
    {
        return [
            ReplacedSkillPreviewExtension::class,
        ];
    }

    #[Override]
    public function instructionSources(): array
    {
        return [
            SkillsInstructionSource::class,
        ];
    }

    #[Override]
    public function publishedChangeEvents(): array
    {
        return [
            SkillCreated::class,
            SkillUpdated::class,
            SkillDeleted::class,
        ];
    }
}
