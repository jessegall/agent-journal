<?php

declare(strict_types=1);

namespace App\Http\Pages\Help;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Help\HelpArticleBuilder;
use App\Http\Help\HelpContentsBuilder;
use App\Http\Layouts\HelpPageLayout;
use App\Http\Requests\HelpGuideShowRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the guide for those who build extensions.
 */
#[TypeScript]
#[PageRequest(HelpGuideShowRequest::class)]
#[Route('/help/guide/{page}', 'help.guide.show', ['auth'])]
final class HelpGuidePage extends HelpPageLayout
{
    #[Hidden, FromContainer(HelpContentsBuilder::class)]
    public HelpContentsBuilder $contentsBuilder;

    #[Hidden, FromContainer(HelpArticleBuilder::class)]
    public HelpArticleBuilder $articles;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->request->guidePage()->title;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function contents(): Option
    {
        return new Some($this->contentsBuilder->ofGuide());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function article(): Option
    {
        return new Some($this->articles->ofGuide($this->request->guidePage()));
    }
}
