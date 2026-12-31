<?php

declare(strict_types=1);

namespace Domain\Tags;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Records\Events\RecordTypesDeleted;
use App\Enums\Icon;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use Domain\Tags\Commands\DeleteTag\DeleteTagCommand;
use Domain\Tags\Commands\JoinTags\JoinTagsCommand;
use Domain\Tags\Commands\RenameTag\RenameTagCommand;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Commands\UntagRecords\UntagRecordsCommand;
use Domain\Tags\Commands\UntagTypes\UntagTypesCommand;
use Domain\Tags\Data\TagChoicesPropsData;
use Domain\Tags\Http\Pages\TagShowPage;
use Domain\Tags\Http\Pages\TagsIndexPage;
use Domain\Tags\Http\TagBadgeSource;
use Domain\Tags\Http\TagFilterExtension;
use Domain\Tags\Http\TagLineExtension;
use Domain\Tags\Listeners\UntagDeletedTypes;
use Domain\Tags\Mcp\TagsOverviewExtension;
use Domain\Tags\Mcp\Tools\AddTagsTool;
use Domain\Tags\Mcp\Tools\IndexTagsTool;
use Domain\Tags\Mcp\Tools\ReadTagTool;
use Domain\Tags\Mcp\Tools\RemoveTagsTool;
use Domain\Tags\Models\Tag;
use Domain\Tags\Overview\TagOverviewSection;
use Override;

/**
 * The Tags domain: a subject by its name, which gathers records of every sort that takes tags.
 */
#[Registers(
    models: ['tag' => Tag::class],
    commands: [
        TagRecordsCommand::class,
        UntagRecordsCommand::class,
        UntagTypesCommand::class,
        RenameTagCommand::class,
        JoinTagsCommand::class,
        DeleteTagCommand::class,
    ],
    tools: [IndexTagsTool::class, ReadTagTool::class, AddTagsTool::class, RemoveTagsTool::class],
    pages: [TagsIndexPage::class, TagShowPage::class],
    extensions: [
        TagBadgeSource::class,
        TagFilterExtension::class,
        TagLineExtension::class,
        TagOverviewSection::class,
        TagsOverviewExtension::class,
    ],
)]
final readonly class TagsDomain implements Domain, SharedPropsProvider
{
    #[Override]
    public function title(): string
    {
        return __('tags.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('tags.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    #[Override]
    public function listeners(): array
    {
        return [RecordTypesDeleted::class => [UntagDeletedTypes::class]];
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
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'tags.index',
                __('tags.navigation.label'),
                Icon::Tag,
                section: NavigationSection::Knowledge,
                position: 27,
                words: [__('tags.navigation.words')],
            ),
        );
    }

    #[Override]
    public function sharedProps(): array
    {
        return [TagChoicesPropsData::class];
    }
}
