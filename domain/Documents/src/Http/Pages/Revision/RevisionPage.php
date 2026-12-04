<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Revision;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\PageObject;
use App\Http\Pages\ReaderPage\ReaderPage;
use Domain\Documents\Data\RevisionView;
use Domain\Documents\Http\Pages\Revision\Resolvers\RevisionBodyResolver;
use Domain\Documents\Http\Pages\Revision\Resolvers\RevisionResolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One saved revision of a document on its own page: the revision and its text as safe HTML.
 */
#[TypeScript]
final class RevisionPage extends PageObject
{
    public const string COMPONENT = 'documents/Revision';

    public readonly ReaderPage $reader;

    public readonly string $savedLabel;

    public readonly string $historicalLabel;

    public readonly string $emptyLabel;

    public function __construct(
        #[Resolver(RevisionResolver::class)]
        public readonly RevisionView $revision,
        #[Resolver(RevisionBodyResolver::class)]
        public readonly string $bodyHtml,
    ) {
        $this->reader = ReaderPage::from([
            'title' => $this->revision->title,
            'subtitle' => $this->revision->abstract,
            'actions' => ['secondary' => $this->currentTextActions()],
        ]);
        $this->savedLabel = 'Saved';
        $this->historicalLabel = 'Historical';
        $this->emptyLabel = 'This revision has no text.';
    }

    /** @return list<PageActionData> */
    private function currentTextActions(): array
    {
        if (! $this->revision->isHistorical) {
            return [];
        }

        $url = route('documents.document', $this->revision->documentNumber, false);

        return [PageActionData::visit('Current text', $url)];
    }

    public function title(): string
    {
        return "Doc {$this->revision->documentNumber}, revision {$this->revision->number}";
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
