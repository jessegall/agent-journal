<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use Domain\Machines\MachinesDomain;
use Illuminate\Filesystem\Filesystem;

/**
 * The four words a person compares between the journal and the machine.
 */
final readonly class FourWords
{
    /**
     * Slow on purpose, so no key can be tried until the words fit within the minutes of a line.
     */
    private const int ROUNDS = 100_000;

    public function __construct(private Filesystem $files) {}

    /**
     * The four words of a first meeting, from the digests of both keys and the number of the line.
     *
     * @param  string  $journalKeyDigest
     * @param  string  $machineKeyDigest
     * @param  string  $meeting
     * @return list<string>
     */
    public function of(string $journalKeyDigest, string $machineKeyDigest, string $meeting): array
    {
        $said = "{$journalKeyDigest}\n{$machineKeyDigest}\n{$meeting}";
        $salt = $this->files->get(resource_path(MachinesDomain::RESOURCES.'/words.salt'));
        $bytes = hash_pbkdf2('sha256', $said, $salt, self::ROUNDS, 8, true);
        $list = $this->files->lines(resource_path(MachinesDomain::RESOURCES.'/words.txt'))->filter()->values()->all();

        return array_map(static fn (string $two): string => $list[self::placeOf($two, count($list))], str_split($bytes, 2));
    }

    /**
     * The place in the list that two bytes name, the high one first.
     */
    private static function placeOf(string $two, int $words): int
    {
        return ((ord($two[0]) << 8) | ord($two[1])) % $words;
    }
}
