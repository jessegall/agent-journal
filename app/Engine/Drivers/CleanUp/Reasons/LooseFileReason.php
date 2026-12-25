<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp\Reasons;

use App\Engine\Drivers\CleanUp\Contracts\CleanUpReason;
use App\Engine\Options\Option;
use Override;

/**
 * Files in the copy that are in no commit, other than those git ignores.
 */
final readonly class LooseFileReason implements CleanUpReason
{
    /**
     * The most of them the text names; it always says how many there are.
     */
    private const int NAMED_LIMIT = 10;

    /**
     * @param  list<string>  $names  the first of them
     * @param  int  $count  how many there are
     */
    private function __construct(public array $names, public int $count) {}

    /**
     * The loose files besides those that may be lost; none when nothing else is loose.
     *
     * @param  list<string>  $names  the first of them
     * @param  int  $count  how many there are
     * @param  list<string>  $lostFiles
     * @return Option<self>
     */
    public static function besides(array $names, int $count, array $lostFiles): Option
    {
        $kept = array_values(array_diff($names, $lostFiles));
        $keptCount = $count - count($names) + count($kept);

        return Option::when($keptCount > 0, new self($kept, $keptCount));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(): string
    {
        return trans_choice('core.engine.drivers.clean_up.loose_files', $this->count, [
            'names' => implode(', ', array_slice($this->names, 0, self::NAMED_LIMIT)),
        ]);
    }
}
