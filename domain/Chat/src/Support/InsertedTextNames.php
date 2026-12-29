<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\PageMemory;
use App\Engine\Options\Option;
use Domain\Chat\Contracts\ComposerInsertion;

/**
 * Names the texts the buttons of the message field put in messages, such as the token of a secret.
 */
final readonly class InsertedTextNames
{
    public function __construct(private Journal $journal, private PageMemory $page) {}

    /**
     * What each inserted text is shown as to the viewer, by that text.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        return $this->page->remember(self::class, $this->readNames(...));
    }

    /**
     * What each inserted text is called now.
     *
     * @return array<string, string>
     */
    private function readNames(): array
    {
        $insertions = $this->journal->extensions()->implementing(ComposerInsertion::class)->make();

        return array_merge(
            ...array_map(static fn (ComposerInsertion $one): array => $one->names(), $insertions),
        );
    }

    /**
     * The texts with the name of each inserted text in its place.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, string>  $texts
     * @return array<TKey, string>
     */
    public function textsOf(array $texts): array
    {
        // Every step of an agent comes here without a text, and nothing has to be looked up for none.
        if (! array_any($texts, static fn (string $text): bool => Option::fromValue($text)->isDefined())) {
            return $texts;
        }

        $names = $this->all();

        return array_map(strtr(?, $names), $texts);
    }
}
