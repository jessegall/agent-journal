<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Documents\Models\Document;
use Domain\Questions\Contracts\RevisionedShownSource;
use Domain\Questions\Dto\ShownRecord;
use Domain\Questions\Enums\ShownType;
use Domain\Questions\QuestionsDomain;
use Illuminate\Contracts\Auth\Access\Gate;
use Override;

/**
 * Lets a document be shown by a question, as a line that opens it.
 */
#[RequiresOptionalDomain(QuestionsDomain::class)]
final readonly class ShownDocumentSource implements RevisionedShownSource
{
    public function __construct(private Gate $gate) {}

    #[Override]
    public function type(): string
    {
        return 'document';
    }

    #[Override]
    public function shownTo(string $id, Actor $actor): Option
    {
        return Document::findById($id)
            ->filter(fn (Document $document): bool => $this->gate->forUser($actor)->allows('view', $document))
            ->map(static fn (Document $document): ShownRecord => new ShownRecord(
                ShownType::Document,
                revision: Option::fromValue($document->newestRevisionNumber())
                    ->filter(static fn (int $number): bool => $number > 0),
            ));
    }

    #[Override]
    public function revisionAddress(string $id, int $revision): string
    {
        return route('documents.revision', [$id, $revision]);
    }

    #[Override]
    public function addressesOf(array $ids): array
    {
        $addresses = [];

        foreach (Document::query()->whereKey($ids)->textsOf('id') as $id) {
            $addresses[$id] = new Some(route('documents.show', $id));
        }

        return $addresses;
    }
}
