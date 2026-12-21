<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Chat\Contracts\ComposerInsertion;

/**
 * Names the texts the buttons of the message field put in messages, such as the token of a secret.
 */
final readonly class InsertedTextNames
{
    public function __construct(private Journal $journal) {}

    /**
     * What each inserted text is shown as to the viewer, by that text.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        $insertions = $this->journal->extensions()->implementing(ComposerInsertion::class)->make();

        return array_merge(...array_map(static fn (ComposerInsertion $one): array => $one->names(), array_values($insertions)));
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
        $names = $this->all();

        return array_map(static fn (string $text): string => strtr($text, $names), $texts);
    }
}
