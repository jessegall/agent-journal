<?php

declare(strict_types=1);

namespace App\Http\Pages\Help;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Data\Help\HelpToolData;
use App\Http\Data\Help\MissingToolData;
use App\Http\Help\HelpContentsBuilder;
use App\Http\Help\HelpToolBuilder;
use App\Http\Layouts\HelpPageLayout;
use App\Http\Requests\HelpToolShowRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Mcp\ToolGroupCollector;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tool of the agents, made from the tool itself; for a name no tool has, the tools whose name is closest.
 */
#[TypeScript]
#[PageRequest(HelpToolShowRequest::class)]
#[Route('/help/tools/{tool}', 'help.tools.show', ['auth'])]
final class HelpToolPage extends HelpPageLayout
{
    #[Hidden, FromContainer(HelpContentsBuilder::class)]
    public HelpContentsBuilder $contentsBuilder;

    #[Hidden, FromContainer(HelpToolBuilder::class)]
    public HelpToolBuilder $tools;

    #[Hidden, FromContainer(ToolGroupCollector::class)]
    public ToolGroupCollector $collector;

    /**
     * What the tool does and takes; none for a tool that is not there.
     *
     * @var ClosureLazy|Option<HelpToolData>
     */
    #[Computed]
    public ClosureLazy|Option $tool {
        get => DataResolver::lazyReadOf($this->readTool(...));
    }

    /**
     * What there is to say of a tool that is not there; none for one that is.
     *
     * @var ClosureLazy|Option<MissingToolData>
     */
    #[Computed]
    public ClosureLazy|Option $missingTool {
        get => DataResolver::lazyReadOf($this->readMissingTool(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->request->toolName();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function contents(): Option
    {
        $group = $this->collector->groupWith($this->request->toolName());

        return new Some($this->contentsBuilder->ofTools($group));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function mainComponent(): Option
    {
        $isThere = $this->collector->groupWith($this->request->toolName())->isDefined();
        $component = $isThere ? 'pages/help/HelpTool' : 'pages/help/MissingTool';

        return new Some(PageComponentData::ofPage(self::class, $component));
    }

    /**
     * What the tool does and takes.
     *
     * @return Option<HelpToolData>
     */
    private function readTool(): Option
    {
        return $this->tools->toolNamed($this->request->toolName());
    }

    /**
     * The tools whose name is closest to the one that is not there.
     *
     * @return Option<MissingToolData>
     */
    private function readMissingTool(): Option
    {
        $name = $this->request->toolName();
        $isMissing = $this->collector->groupWith($name)->isEmpty();

        return Option::when($isMissing, fn (): MissingToolData => $this->tools->missing($name));
    }
}
