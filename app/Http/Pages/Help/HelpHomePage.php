<?php

declare(strict_types=1);

namespace App\Http\Pages\Help;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Data\Help\HelpFrontData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Help\HelpHomeReader;
use App\Http\Layouts\HelpPageLayout;
use App\Http\Requests\HelpIndexRequest;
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
 * Where the help opens: its search, every subject, and the two parts for those who build.
 */
#[TypeScript]
#[Route('/help', 'help', ['auth'])]
#[PageRequest(HelpIndexRequest::class)]
final class HelpHomePage extends HelpPageLayout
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
        get => Lazy::closure($this->home->openingSubjects(...));
    }

    /**
     * The guide for extensions and the tools, each with how much it holds.
     *
     * @var ClosureLazy|list<ReadingLinkData>
     */
    #[Computed]
    #[DataCollectionOf(ReadingLinkData::class)]
    public ClosureLazy|array $areas {
        get => Lazy::closure($this->home->openingAreas(...));
    }

    /**
     * The first pages extensions fill, shown in place of the journal's subjects.
     *
     * @var ClosureLazy|list<HelpFrontData>
     */
    #[Computed]
    #[DataCollectionOf(HelpFrontData::class)]
    public ClosureLazy|array $fronts {
        get => Lazy::closure($this->home->fronts(...));
    }

    /**
     * The link to the help of the journal; none when this page is it.
     *
     * @var ClosureLazy|Option<ReadingLinkData>
     */
    #[Computed]
    public ClosureLazy|Option $journalLink {
        get => DataResolver::lazyReadOf($this->home->journalLink(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->name();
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
