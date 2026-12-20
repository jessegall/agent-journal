<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Domains\Attributes\TextColumns;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Domains\DomainModel;
use App\Engine\Options\Option;

/**
 * One saved version of the text of its root, with who wrote it.
 */
trait HoldsTextVersion
{
    use BelongsToOneActor;
    use MatchesNumber;

    /**
     * Keeps the text as it is now in this version.
     */
    public function keepTextOf(DomainModel&WrittenText $text): void
    {
        foreach (TextColumns::of($text)->all() as $column) {
            $this->setAttribute($column, $text->getAttribute($column));
        }

        $this->save();
    }

    /**
     * The title as it was written then.
     */
    public function writtenTitle(): string
    {
        return $this->writtenIn($this->columns()->title);
    }

    /**
     * The body as it was written then; blank when it had none.
     */
    public function writtenBody(): string
    {
        return $this->writtenIn($this->columns()->body);
    }

    /**
     * The columns that hold the text, named by the class of its root.
     */
    private function columns(): TextColumns
    {
        return TextColumns::of($this->root()->getRelated());
    }

    /**
     * The text of the column; blank when it had none.
     */
    private function writtenIn(string $column): string
    {
        return Option::ensure($this->getAttribute($column))->getOrElse(WrittenText::EMPTY_TEXT);
    }
}
