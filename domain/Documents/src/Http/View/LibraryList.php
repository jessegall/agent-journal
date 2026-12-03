<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View;

use App\Projects\Contracts\ProjectRowLabel;
use App\Projects\Dtos\ProjectOwner;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Data\PublicationList;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The documents or the reports the library's filters find, and where Show more goes on from when there are more.
 */
#[TypeScript]
final class LibraryList extends Data
{
    /**
     * @param  list<LibraryRow>  $rows
     */
    public function __construct(
        #[DataCollectionOf(LibraryRow::class)]
        public readonly array $rows,
        public readonly string|null $next,
        public readonly int $total,
    ) {}

    /**
     * The library's list of the documents or reports found, each row with the label of its project.
     */
    public static function ofPublications(PublicationList $list, ProjectRowLabel $projects): self
    {
        return self::from([
            'rows' => array_map(fn (PublicationCard $card) => [
                'card' => $card,
                'project' => $projects->labelFor(ProjectOwner::fromKey($card->ownerKey)),
            ], $list->rows),
            'next' => $list->next,
            'total' => $list->total,
        ]);
    }
}
