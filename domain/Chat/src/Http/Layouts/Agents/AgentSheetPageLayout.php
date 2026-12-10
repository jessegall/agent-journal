<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts\Agents;

use App\Deprecated\Http\Pages\Agents\AgentGeneralPage;
use App\Deprecated\Http\Pages\Agents\Data\AgentSheetData;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * An agent's page with a sheet open beside its General tab, at its own address, such as the agent's terminal: a domain
 * adds one with a page that extends this, a route of its own and registerChild().
 *
 * @deprecated
 */
abstract class AgentSheetPageLayout extends AgentGeneralPage
{
    /**
     * The General tab stays chosen under the sheet.
     */
    #[Computed]
    public string $tab {
        get => $this->tab ??= AgentGeneralPage::key();
    }

    /**
     * The sheet the page opens.
     */
    #[Computed]
    public ClosureLazy|AgentSheetData|null $sheet {
        get => Lazy::closure(fn () => new AgentSheetData(static::key(), static::label(), static::sheetComponent()));
    }

    /**
     * The component that draws the sheet, from its owner's resources/js folder.
     */
    abstract protected static function sheetComponent(): PageComponentData;
}
