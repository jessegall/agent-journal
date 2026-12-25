<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The most memory all programs of a process held together at one moment.
 */
final class UsedMemoryData extends JournalData
{
    /**
     * What a report of a machine looks like: the kilobytes, and whether a part was not measured.
     */
    private const string REPORT = '/^\s*(\d{1,12}) (yes|no)\s*$/';

    /**
     * @param  int  $bytes
     * @param  bool  $isIncomplete  whether a part of its work was done where the machine cannot measure it
     */
    public function __construct(public readonly int $bytes, public readonly bool $isIncomplete = false) {}

    /**
     * What the report of a machine says; none for one that says nothing, or that nothing was held.
     *
     * @param  string  $report
     * @return Option<self>
     */
    public static function fromReport(string $report): Option
    {
        if (preg_match(self::REPORT, $report, $found) !== 1 || (int) $found[1] === 0) {
            return new None();
        }

        $memory = self::from([
            'bytes' => (int) $found[1] * 1024,
            'isIncomplete' => $found[2] === 'yes',
        ]);

        return new Some($memory);
    }

    /**
     * The same as a machine reports it.
     */
    public function toReport(): string
    {
        $isIncomplete = $this->isIncomplete ? 'yes' : 'no';

        return intdiv($this->bytes, 1024)." {$isIncomplete}";
    }
}
