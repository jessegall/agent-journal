<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Options\Some;
use App\Engine\Settings\Data\SettingChoiceData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use Override;

/**
 * The engine's own test domain: boxes and their books.
 */
#[Registers(
    models: ['box' => Box::class],
    commands: [
        SignBoxCommand::class,
        StockBoxCommand::class,
        LabelBoxCommand::class,
        LabelOwnBoxCommand::class,
        SealBoxLabelCommand::class,
        ShelveBookCommand::class,
        FindBookCommand::class,
        NameReadersCommand::class,
        FailAfterStockingCommand::class,
        StockTwoBoxesCommand::class,
        StockBoxesTogetherCommand::class,
        StockThenFailTogetherCommand::class,
        NestCommand::class,
    ],
    states: [
        BoxRootState::class,
        BoxValidationState::class,
        BoxNoteState::class,
        BoxPackingState::class,
        BoxTagState::class,
    ],
    extensions: [BoxCommandSource::class, BoxRunSubjectResolver::class],
)]
final readonly class TestDomain implements Domain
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
    public function settings(): array
    {
        return [
            SettingDeclaration::text(
                'boxes.label_prefix',
                'Box label prefix',
                'Comes before every box label.',
                SettingGroup::Domain,
                'Box',
                new Some('text'),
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
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('boxes.index', 'Boxes', Icon::Records));
    }
}
