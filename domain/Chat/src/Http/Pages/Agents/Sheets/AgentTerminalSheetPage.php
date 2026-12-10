<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Agents\Sheets;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\PagePropertySet;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Chat\Data\AgentTerminalData;
use Domain\Chat\Http\Layouts\Agents\AgentSheetPageLayout;
use Domain\Chat\Http\Pages\Chat\HasChatScroll;
use Domain\Chat\Http\Pages\Chat\Resolvers\AgentTerminalDataResolver;
use Domain\Chat\Http\Support\ChatScrollSource;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's page with its Terminal open in a sheet beside it, at its own address.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentTerminalSheetPage extends AgentSheetPageLayout
{
    use HasChatScroll;

    public const string ROUTE = 'agents.terminal';

    #[DataResolver(AgentTerminalDataResolver::class)]
    public ClosureLazy|AgentTerminalData $terminal;

    public static function key(): string
    {
        return 'terminal';
    }

    public static function label(): string
    {
        return 'Terminal';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    /**
     * The scroll values of the occurrences this visit names.
     */
    protected function contributePageProperties(PagePropertySet $fields): void
    {
        $fields->add(ChatScrollSource::class, $this->scroll->properties());
    }

    protected static function sheetComponent(): PageComponentData
    {
        return new PageComponentData('Chat', 'components/terminal/AgentTerminalView');
    }
}
