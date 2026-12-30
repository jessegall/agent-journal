<?php

declare(strict_types=1);

namespace Tests\PageSwitches\Values;

/**
 * A value that hides in one value of a page: the parts of it that always change together, with what changes them.
 */
final readonly class ValuePart
{
    /**
     * @param  list<string>  $names  the parts by their highest name, such as header in place of header.title
     * @param  int  $bytes  how much they take together
     * @param  list<string>  $happenings  what changes them; empty when nothing did
     * @param  int  $bytesUnchanged  how much of them stayed the same then, such as the other items of a list
     * @param  bool  $isSameForAll  whether every record has the same
     */
    public function __construct(
        public array $names,
        public int $bytes,
        public array $happenings,
        public int $bytesUnchanged,
        public bool $isSameForAll,
    ) {}

    /**
     * The part in a line: what it is, how much it takes and when it changes.
     */
    public function describe(int $mostUnchangedBytes): string
    {
        return sprintf('%7d  %s  <- %s', $this->bytes, implode(', ', $this->names), $this->reason($mostUnchangedBytes));
    }

    /**
     * What changes the part, or what to do with one that nothing changes.
     */
    private function reason(int $mostUnchangedBytes): string
    {
        if ($this->happenings !== []) {
            $wish = $this->bytesUnchanged > $mostUnchangedBytes ? ' (too much of it stays the same)' : '';

            return implode('; ', $this->happenings).$wish;
        }

        if ($this->isSameForAll) {
            return 'the same for two records, and nothing made here changes it: send it once';
        }

        return 'nothing made here changes it: send it with the page, or make what does happen';
    }
}
