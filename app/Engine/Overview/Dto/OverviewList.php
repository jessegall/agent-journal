<?php

declare(strict_types=1);

namespace App\Engine\Overview\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Overview\Enums\ShorteningTurn;

/**
 * Lines of an overview that may become fewer when the overview is too long, the least important ones last.
 */
final class OverviewList extends JournalDto
{
    /**
     * @param  list<string>  $lines
     * @param  ShorteningTurn  $turn
     * @param  int  $keptCount  how many lines always stay
     * @param  int  $leftOutCount  how many more there are than the lines
     * @param  string  $leftOutText  the key of the text that counts them and names the tool that reads them
     * @param  array<string, string>  $leftOutValues  the other values of that text
     */
    public function __construct(
        public readonly array $lines,
        public readonly ShorteningTurn $turn,
        public readonly int $keptCount,
        public readonly int $leftOutCount,
        public readonly string $leftOutText,
        public readonly array $leftOutValues = [],
    ) {}

    /**
     * The list with lines taken off its end until it is that much shorter, or holds only those that always stay.
     */
    public function shortenedBy(int $bytes): self
    {
        $targetBytes = $this->bytes() - $bytes;
        $shorter = $this;

        while ($shorter->bytes() > $targetBytes && count($shorter->lines) > $this->keptCount) {
            $shorter = $shorter->withoutLastLine();
        }

        return $shorter;
    }

    /**
     * The list as one text, closed by the line that counts what is left out.
     */
    public function text(): string
    {
        $lines = $this->lines;

        if ($this->leftOutCount > 0) {
            $lines[] = trans_choice($this->leftOutText, $this->leftOutCount, $this->leftOutValues);
        }

        return implode("\n", $lines);
    }

    /**
     * How long the text of the list is.
     */
    public function bytes(): int
    {
        return strlen($this->text());
    }

    /**
     * The list without its last line, which counts as left out.
     */
    private function withoutLastLine(): self
    {
        return clone ($this, [
            'lines' => array_slice($this->lines, 0, -1),
            'leftOutCount' => $this->leftOutCount + 1,
        ]);
    }
}
