<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\SystemLogEntryPanelData;
use App\Http\Layouts\Settings\SystemLogPageLayout;
use App\Http\Requests\SystemLogEntryRequest;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Contracts\PanelScreen;
use App\Http\Screens\Data\ChildScreenTabData;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The system log with the details of one entry in the panel beside it.
 */
#[TypeScript]
#[ChildAddress('{entry}', 'settings.system-log.show')]
final class SystemLogEntryPage extends SystemLogPageLayout implements PanelScreen
{
    #[Hidden, FromContainer(SystemLogEntryRequest::class)]
    public SystemLogEntryRequest $request;

    /**
     * The entry the address names, with the labels of its details.
     */
    #[DataResolver(SystemLogEntryPanelDataResolver::class)]
    public ClosureLazy|SystemLogEntryPanelData $systemLogEntry;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'entry';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function label(): string
    {
        return __('core.pages.settings.system_log.entry_label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function icon(): Icon
    {
        return Icon::Activity;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function route(): string
    {
        return 'settings.system-log.show';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function position(): int
    {
        return 10;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'pages/settings/partials/SystemLogEntryPanel');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function panelTabs(): array
    {
        return [ChildScreenTabData::ofPage(self::class, ['entry' => $this->request->recordId()])];
    }

    /**
     * The page itself is the open panel.
     *
     * @return Option<class-string<self>>
     */
    #[Override]
    final protected function openPanelPage(): Option
    {
        return new Some(self::class);
    }
}
