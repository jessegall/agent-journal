<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Records\Contracts\ChangeSource;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Carbon\CarbonImmutable;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Illuminate\Support\Collection;

/**
 * The documents made or changed in a window, each with its title.
 */
final readonly class DocumentChangeSource implements ChangeSource
{
    public const string UNPUBLISHED = 'A document with no published revision yet';

    /**
     * @param  DocumentResolver<Collection<int, Document>>  $documents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('currentRevision')]
        #[Scoped(DocumentResolver::CHANGED_BETWEEN, new Bind('from', 'window'), new Bind('until', 'window'))]
        private DocumentResolver $documents,

    ) {}

    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $changes = [];

        foreach ($this->documents->resolve() as $document) {
            $reference = "doc {$document->number}";
            $title = $document->currentRevision === null ? self::UNPUBLISHED : $document->currentRevision->title;
            $changes[] = $document->changeSince($from, $reference, $title);
        }

        return $changes;
    }
}
