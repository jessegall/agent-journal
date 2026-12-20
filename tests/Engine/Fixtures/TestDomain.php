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
use App\Engine\Settings\Data\SettingChoiceData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use Override;

/**
 * The engine's own test domain: boxes and their books.
 */
final readonly class TestDomain implements Domain, ExtensionProvider
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return 'Boxes';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return '';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    /**
     * {@inheritDoc}
     */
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tools(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function migrations(): string
    {
        return __DIR__.'/migrations';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordTypes(): array
    {
        return ['box' => Box::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    /**
     * {@inheritDoc}
     */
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
            new SettingDeclaration(
                'boxes.size',
                'Box size',
                'How big a new box is.',
                SettingGroup::Domain,
                SettingType::Choice,
                'small',
                choices: self::sizes(...),
            ),
        ];
    }

    /**
     * The sizes a box can have.
     *
     * @return list<SettingChoiceData>
     */
    private static function sizes(): array
    {
        return [SettingChoiceData::of('small', 'Small'), SettingChoiceData::of('large', 'Large')];
    }

    /**
     * {@inheritDoc}
     */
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('boxes.index', 'Boxes', Icon::Records));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extensions(): array
    {
        return [BoxCommandSource::class, BoxRunSubjectResolver::class];
    }
}
