<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Engine\Sessions\MessageKeyFilter;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\ComposerInsertion;
use Domain\Chat\Data\ComposerData;
use Domain\Chat\Support\InsertedTextNames;
use Override;

/**
 * Gives the message field the shape of a key and the button another domain adds to it.
 *
 * @implements PageResolver<ComposerData>
 */
final readonly class ComposerResolver implements PageResolver
{
    public function __construct(private Journal $journal, private InsertedTextNames $names) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ComposerData
    {
        $insertions = $this->journal->extensions()->implementing(ComposerInsertion::class)->make();
        $insertion = Option::fromValue(array_first($insertions));

        return ComposerData::from([
            'keyPattern' => MessageKeyFilter::pattern(),
            'names' => $this->names->all(),
            'insertion' => $insertion->map(
                static fn (ComposerInsertion $first): PageComponentData => $first->component(),
            ),
        ]);
    }
}
