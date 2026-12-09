<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Agents\Sheets;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Chat\Data\AgentTerminalData;
use Domain\Chat\Http\Layouts\Agents\AgentSheetPageLayout;
use Domain\Chat\Http\Pages\Chat\HasChatScroll;
use Domain\Chat\Http\Pages\Chat\Resolvers\AgentTerminalDataResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's page with its Terminal open in a sheet beside it, at its own address.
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

    /** @return array<string, mixed> */
    public function with(): array
    {
        $pageProperties = parent::with();
        $scrollProperties = $this->scroll->properties();

        return [
            ...$pageProperties,
            ...$scrollProperties,
        ];
    }

    protected static function sheetComponent(): PageComponentData
    {
        return new PageComponentData('Chat', 'components/terminal/AgentTerminalView');
    }
}
