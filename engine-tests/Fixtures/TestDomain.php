<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use EngineTests\Fixtures\StockBoxCommand;
use EngineTests\Fixtures\ShelveBookCommand;
use EngineTests\Fixtures\FindBookCommand;
use EngineTests\Fixtures\NameReadersCommand;
use EngineTests\Fixtures\FailAfterStockingCommand;
use EngineTests\Fixtures\StockTwoBoxesCommand;
use EngineTests\Fixtures\StockBoxesTogetherCommand;
use EngineTests\Fixtures\StockThenFailTogetherCommand;
use EngineTests\Fixtures\NestCommand;
use EngineTests\Fixtures\BoxKeeperOnlyCommand;

/**
 * The engine's own test domain: boxes and their books.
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
            StockBoxCommand::class,
            ShelveBookCommand::class,
            FindBookCommand::class,
            NameReadersCommand::class,
            FailAfterStockingCommand::class,
            StockTwoBoxesCommand::class,
            StockBoxesTogetherCommand::class,
            StockThenFailTogetherCommand::class,
            NestCommand::class,
            BoxKeeperOnlyCommand::class,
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
        return ['box' => Box::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    public function settings(): array
    {
        return [new SettingDeclaration('boxes.label_prefix', 'Box label prefix', SettingType::Text, 'Box')];
    }

    public function states(): array
    {
        return [BoxRootState::class, BoxValidationState::class, BoxNoteState::class];
    }

    /**
     * The test domain puts no page in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::none();
    }

    public function childPages(): array
    {
        return [];
    }
}
