<?php

declare(strict_types=1);

namespace App\Http\Pages\Help;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Help\HelpHomeReader;
use App\Http\Layouts\HelpPageLayout;
use App\Http\Requests\HelpJournalRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The help of the journal itself, one step behind the first page an extension fills.
 */
#[TypeScript]
#[PageRequest(HelpJournalRequest::class)]
#[Route('/help/journal', 'help.journal', ['auth'])]
final class HelpJournalPage extends HelpPageLayout
{
    #[Hidden, FromContainer(HelpHomeReader::class)]
    public HelpHomeReader $home;

    /**
     * Every subject there is help about.
     *
     * @var ClosureLazy|list<ReadingLinkData>
     */
    #[Computed]
    #[DataCollectionOf(ReadingLinkData::class)]
    public ClosureLazy|array $subjects {
        get => Lazy::closure($this->home->subjects(...));
    }

    /**
     * The guide for extensions and the tools, each with how much it holds.
     *
     * @var ClosureLazy|list<ReadingLinkData>
     */
    #[Computed]
    #[DataCollectionOf(ReadingLinkData::class)]
    public ClosureLazy|array $areas {
        get => Lazy::closure($this->home->areas(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.http.help.journal');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function mainComponent(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'pages/help/HelpHome'));
    }
}
