<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;

/**
 * The engine's own test domain: boxes and their books.
 */
final readonly class TestDomain implements Domain
{
    public function requires(): array
    {
        return [];
    }

    public function api(): string
    {
        return TestDomainApi::class;
    }

    public function commands(): array
    {
        return [
            SignBoxCommand::class,
            StockBoxCommand::class,
            ShelveBookCommand::class,
            FindBookCommand::class,
            NameReadersCommand::class,
            FailAfterStockingCommand::class,
            StockTwoBoxesCommand::class,
            StockBoxesTogetherCommand::class,
            StockThenFailTogetherCommand::class,
            NestCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return __DIR__.'/migrations';
    }

    public function routes(): array
    {
        return [];
    }

    public function recordTypes(): array
    {
        return [
            'box' => Box::class,
        ];
    }

    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    public function settings(): array
    {
        return [
            new SettingDeclaration('boxes.label_prefix', 'Box label prefix', SettingType::Text, 'Box'),
        ];
    }

    public function states(): array
    {
        return [
            BoxRootState::class,
            BoxValidationState::class,
            BoxNoteState::class,
            BoxPackingState::class,
        ];
    }

    /**
     * A page without a route in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('boxes.index', 'Boxes', Icon::Records));
    }

    public function pages(): array
    {
        return [];
    }
}
