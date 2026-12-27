<?php

declare(strict_types=1);

namespace App\Http\Pages\Help;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\Help\HelpToolGroupData;
use App\Http\Enums\HelpArea;
use App\Http\Help\HelpContentsBuilder;
use App\Http\Help\HelpToolBuilder;
use App\Http\Layouts\HelpPageLayout;
use App\Http\Requests\HelpToolIndexRequest;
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
 * Every tool an agent can have, in the groups they belong to.
 */
#[TypeScript]
#[PageRequest(HelpToolIndexRequest::class)]
#[Route('/help/tools', 'help.tools', ['auth'])]
final class HelpToolsPage extends HelpPageLayout
{
    #[Hidden, FromContainer(HelpContentsBuilder::class)]
    public HelpContentsBuilder $contentsBuilder;

    #[Hidden, FromContainer(HelpToolBuilder::class)]
    public HelpToolBuilder $tools;

    /**
     * The tools of each domain, of the journal itself and of each plugin.
     *
     * @var ClosureLazy|list<HelpToolGroupData>
     */
    #[Computed]
    #[DataCollectionOf(HelpToolGroupData::class)]
    public ClosureLazy|array $toolGroups {
        get => Lazy::closure($this->tools->groups(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return HelpArea::Tools->label();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function contents(): Option
    {
        return new Some($this->contentsBuilder->ofTools());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function mainComponent(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'pages/help/HelpTools'));
    }
}
