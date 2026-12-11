<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;

/**
 * The engine's own test domain: shelves and their books.
 */
final readonly class TestDomain implements Domain
{
    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            StockShelfHandler::class,
            ShelveBookHandler::class,
            FindBookHandler::class,
            NameReadersHandler::class,
            FailAfterStockingHandler::class,
            StockTwoShelvesHandler::class,
            StockShelvesTogetherHandler::class,
            StockThenFailTogetherHandler::class,
            NestHandler::class,
            ShelfKeeperOnlyHandler::class,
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
        return ['shelf' => Shelf::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    public function settings(): array
    {
        return [new SettingDeclaration('shelves.label_prefix', 'Shelf label prefix', SettingType::Text, 'Shelf')];
    }

    public function states(): array
    {
        return [ShelfRootState::class, ShelfCheckState::class, ShelfNoteState::class];
    }

    /**
     * The test domain puts no page in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
