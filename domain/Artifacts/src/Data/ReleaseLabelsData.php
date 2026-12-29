<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;

/**
 * The title of a public copy and the caption of each of its files, in their order.
 */
final class ReleaseLabelsData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<string>  $captions
     */
    public function __construct(public readonly string $title, public readonly array $captions) {}

    /**
     * Whether there is one caption for each of the files.
     */
    public function captionsAll(int $files): bool
    {
        return count($this->captions) === $files;
    }
}
