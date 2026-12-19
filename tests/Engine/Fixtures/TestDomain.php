<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\ExtensionProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Engine\Sessions\Contracts\RunSubjectResolverProvider;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use Override;

/**
 * The engine's own test domain: boxes and their books.
 */
final readonly class TestDomain implements Domain, ExtensionProvider, RunSubjectResolverProvider
{
    #[Override]
    public function title(): string
    {
        return 'Boxes';
    }

    #[Override]
    public function description(): string
    {
        return '';
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    #[Override]
    public function api(): string
    {
        return TestDomainApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            SignBoxCommand::class,
            SignBoxAsUserCommand::class,
            SignBoxAsRobotCommand::class,
            StockBoxCommand::class,
            LabelBoxCommand::class,
            ShelveBookCommand::class,
            FindBookCommand::class,
            NameReadersCommand::class,
            FailAfterStockingCommand::class,
            StockTwoBoxesCommand::class,
            StockBoxesTogetherCommand::class,
            StockThenFailTogetherCommand::class,
            NestCommand::class,
            StockBoxAloneCommand::class,
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [];
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return __DIR__.'/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function recordTypes(): array
    {
        return ['box' => Box::class];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::text(
                'boxes.label_prefix',
                'Box label prefix',
                'Comes before every box label.',
                SettingGroup::Domain,
                'Box',
                'text',
            ),
        ];
    }

    #[Override]
    public function states(): array
    {
        return [
            BoxRootState::class,
            BoxValidationState::class,
            BoxNoteState::class,
            BoxPackingState::class,
            BoxTagState::class,
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('boxes.index', 'Boxes', Icon::Records));
    }

    #[Override]
    public function runSubjectResolvers(): array
    {
        return [BoxRunSubjectResolver::class];
    }

    #[Override]
    public function extensions(): array
    {
        return [BoxCommandSource::class];
    }
}
