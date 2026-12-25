<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A sign-in the updater found on the machine of the journal: which one it is and whose, never its key.
 */
final class FoundSignIn extends JournalDto
{
    /**
     * The fields of one line of the report.
     */
    private const int FIELD_COUNT = 4;

    /**
     * @param  string  $service
     * @param  int  $number  which sign-in of the program it is, counted from 1
     * @param  Option<string>  $username  none for a program that keeps no name
     * @param  Option<string>  $server
     */
    public function __construct(
        public readonly string $service,
        public readonly int $number,
        public readonly Option $username = new None(),
        public readonly Option $server = new None(),
    ) {}

    /**
     * The sign-in one tab-separated line of the report holds; none for a line that lacks a field.
     *
     * @param  string  $line
     * @return Option<self>
     */
    public static function ofLine(string $line): Option
    {
        $fields = explode("\t", $line);

        if (count($fields) < self::FIELD_COUNT || (int) $fields[1] < 1) {
            return None::create();
        }

        [$service, $number, $username, $server] = $fields;

        return new Some(new self($service, (int) $number, Option::fromValue($username), Option::fromValue($server)));
    }
}
