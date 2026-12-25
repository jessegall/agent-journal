<?php

declare(strict_types=1);

namespace App\Http\Pages\Help;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Help\HelpArticleBuilder;
use App\Http\Help\HelpContentsBuilder;
use App\Http\Layouts\HelpPageLayout;
use App\Http\Requests\HelpSubjectShowRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One help page about a subject of the journal, such as how its automations work.
 */
#[TypeScript]
#[PageRequest(HelpSubjectShowRequest::class)]
#[Route('/help/subjects/{subject}/{page}', 'help.subjects.show', ['auth'])]
final class HelpSubjectPage extends HelpPageLayout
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
        return $this->request->subjectPage()->title;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function contents(): Option
    {
        return new Some($this->contentsBuilder->ofSubjects());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function article(): Option
    {
        $subject = $this->request->subject();

        return new Some($this->articles->ofSubject($subject, $this->request->subjectPage()));
    }
}
