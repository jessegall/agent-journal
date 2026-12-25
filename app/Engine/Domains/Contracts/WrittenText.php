<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A record whose text is written on a page of its own, with a title, a body in Markdown and every version it had. Its
 * class names the columns with #[TextColumns].
 *
 * @property string $id
 *
 * @phpstan-require-extends RootModel
 */
interface WrittenText
{
    /**
     * What a title or a body holds until somebody writes in it.
     */
    public const string EMPTY_TEXT = '';

    /**
     * The title as it is written; blank while it has none.
     */
    public function writtenTitle(): string;

    /**
     * The body as it is written; blank while it has none.
     */
    public function writtenBody(): string;

    /**
     * The title, or the word that stands in its place while it is not written yet.
     */
    public function shownTitle(): string;

    /**
     * Which version of the title and the body this is.
     */
    public function textVersion(): int;

    /**
     * The actor who wrote in it last; none for a text nobody wrote in.
     *
     * @return Option<string>
     */
    public function lastWriterId(): Option;

    /**
     * Whether the journal wrote it itself, as the texts that come with it, whoever put the update on.
     */
    public function isShipped(): bool;

    /**
     * When it was changed last.
     */
    public function changedAt(): Carbon;

    /**
     * Whether only its drafter sees it.
     */
    public function isDraft(): bool;

    /**
     * The version with the number.
     *
     * @param  int  $number
     * @return Option<TextRevision>
     */
    public function findRevision(int $number): Option;

    /**
     * Its newest versions, the newest first, without their texts.
     *
     * @return Collection<int, covariant TextRevision>
     */
    public function newestRevisions(): Collection;
}
