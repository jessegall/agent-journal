<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * What a launcher sends of one turn: its mark, the account its login came from and the lines of the stream.
 */
final class ReportedTurn extends JournalDto
{
    /**
     * The word that opens a turn and is followed by its mark.
     */
    private const string TURN = 'turn ';

    /**
     * The word before the id of the account.
     */
    private const string ACCOUNT = 'account ';

    /**
     * @param  string  $mark
     * @param  Option<string>  $accountId  none for the user's own login
     * @param  string  $lines
     */
    public function __construct(
        public readonly string $mark,
        public readonly Option $accountId,
        public readonly string $lines,
    ) {}

    /**
     * The turns of a report, in the order they were sent.
     *
     * @param  string  $report
     * @return list<self>
     */
    public static function allIn(string $report): array
    {
        $turns = [];

        foreach (explode("\n", $report) as $line) {
            if (str_starts_with($line, self::TURN)) {
                $turns[] = new self(substr($line, strlen(self::TURN), 64), new None(), '');

                continue;
            }

            $current = array_key_last($turns);

            if ($current !== null) {
                $turns[$current] = $turns[$current]->with($line);
            }
        }

        return $turns;
    }

    /**
     * The turn with one more line of its report.
     */
    private function with(string $line): self
    {
        if (str_starts_with($line, self::ACCOUNT)) {
            return new self($this->mark, new Some(substr($line, strlen(self::ACCOUNT))), $this->lines);
        }

        return new self($this->mark, $this->accountId, "{$this->lines}{$line}\n");
    }
}
