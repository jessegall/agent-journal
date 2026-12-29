<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Where one container on the machine comes from: the folder it was started from and what it mounts.
 */
final class ContainerOrigin extends JournalDto
{
    /**
     * The fields of one line of the report.
     */
    private const int FIELD_COUNT = 3;

    /**
     * @param  string  $name
     * @param  list<string>  $folders  the folder its Compose project was started from, and what it mounts
     */
    public function __construct(public readonly string $name, public readonly array $folders) {}

    /**
     * The origin one tab-separated line of the report holds; none for a line that lacks a field.
     *
     * @param  string  $line
     * @return Option<self>
     */
    public static function ofLine(string $line): Option
    {
        $fields = explode("\t", $line);

        if (count($fields) < self::FIELD_COUNT) {
            return None::create();
        }

        [$name, $startedIn, $mounts] = $fields;
        $folders = array_values(array_filter([$startedIn, ...explode(',', $mounts)]));

        return new Some(new self(ltrim($name, '/'), $folders));
    }

    /**
     * Whether it was started from or mounts something inside a folder of this name.
     */
    public function isUnder(string $folder): bool
    {
        return array_any($this->folders, str_contains(?, "/{$folder}/"));
    }
}
