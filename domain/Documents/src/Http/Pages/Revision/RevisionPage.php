<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Revision;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\ReaderPage\ReaderPage;
use Domain\Documents\Data\RevisionView;
use Domain\Documents\Http\Pages\Revision\Resolvers\ReaderPageDataResolver;
use Domain\Documents\Http\Pages\Revision\Resolvers\RevisionBodyHtmlDataResolver;
use Domain\Documents\Http\Pages\Revision\Resolvers\RevisionDataResolver;
use Domain\Documents\Http\Requests\RevisionPageRequest;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One saved revision of a document on its own page: the revision, and its text as safe HTML read apart from it.
 *
 * @deprecated
 */
#[TypeScript]
final class RevisionPage extends PageObject
{
    public const string COMPONENT = 'documents/Revision';

    #[DataResolver(ReaderPageDataResolver::class)]
    public ClosureLazy|ReaderPage $reader;

    #[Computed]
    public string $savedLabel {
        get => 'Saved';
    }

    #[Computed]
    public string $historicalLabel {
        get => 'Historical';
    }

    #[Computed]
    public string $emptyLabel {
        get => 'This revision has no text.';
    }

    public function __construct(
        #[DataResolver(RevisionDataResolver::class)]
        public readonly ClosureLazy|RevisionView $revision,
        #[DataResolver(RevisionBodyHtmlDataResolver::class)]
        public readonly ClosureLazy|string $text,
        #[Hidden, FromContainer(RevisionPageRequest::class)]
        public readonly RevisionPageRequest $request,
    ) {}

    public function title(): string
    {
        return "Doc {$this->request->documentNumber()}, revision {$this->request->revisionNumber()}";
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }
}
