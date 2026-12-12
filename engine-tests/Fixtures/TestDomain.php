<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use EngineTests\Fixtures\StockShelfCommand;
use EngineTests\Fixtures\ShelveBookCommand;
use EngineTests\Fixtures\FindBookCommand;
use EngineTests\Fixtures\NameReadersCommand;
use EngineTests\Fixtures\FailAfterStockingCommand;
use EngineTests\Fixtures\StockTwoShelvesCommand;
use EngineTests\Fixtures\StockShelvesTogetherCommand;
use EngineTests\Fixtures\StockThenFailTogetherCommand;
use EngineTests\Fixtures\NestCommand;
use EngineTests\Fixtures\ShelfKeeperOnlyCommand;

/**
 * The engine's own test domain: shelves and their books.
 */
final readonly class TestDomain implements Domain
{
    public function requires(): array
    {
        return [];
    }

    public function commands(): array
    {
        return [
            StockShelfCommand::class,
            ShelveBookCommand::class,
            FindBookCommand::class,
            NameReadersCommand::class,
            FailAfterStockingCommand::class,
            StockTwoShelvesCommand::class,
            StockShelvesTogetherCommand::class,
            StockThenFailTogetherCommand::class,
            NestCommand::class,
            ShelfKeeperOnlyCommand::class,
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
