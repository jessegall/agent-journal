<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * What an inspection of a folder found: its device and inode, each fault that stops it from being used in plain words, and
 * whether the inspection ended at all.
 */
final class FolderInspection extends JournalDto
{
    /**
     * The identity.
     */
    private const string IDENTITY = 'identity ';

    /**
     * The fault.
     */
    private const string FAULT = 'fault ';

    /**
     * @param  list<string>  $faults
     * @param  bool  $isFinished
     * @param  Option<string>  $identity  the device and inode of the folder; none when the inspection did not read them
     */
    public function __construct(
        public readonly array $faults,
        public readonly bool $isFinished,
        public readonly Option $identity = new None(),
    ) {}

    /**
     * What the inspection script printed, one finding a line.
     */
    public static function fromReport(string $report): self
    {
        $trimmed = trim($report);
        $lines = explode("\n", $trimmed);
        $identity = self::identityIn($lines);
        $codes = self::faultsIn($lines);
        $faults = array_map(self::sentenceOf(...), $codes);

        return new self($faults, true, $identity);
    }

    /**
     * A folder Docker would not mount, such as one Docker Desktop does not share.
     */
    public static function refusedByDocker(string $source): self
    {
        return new self([__('projects.folder_check.refused_by_docker', ['folder' => $source])], true);
    }

    /**
     * A check that did not end in time, on a slow disk.
     */
    public static function slow(): self
    {
        return new self([], false);
    }

    /**
     * The device and inode the report names; none when it names none.
     *
     * @param  list<string>  $lines
     * @return Option<string>
     */
    private static function identityIn(array $lines): Option
    {
        foreach ($lines as $line) {
            if (str_starts_with($line, self::IDENTITY)) {
                return new Some(substr($line, strlen(self::IDENTITY)));
            }
        }

        return new None();
    }

    /**
     * Each fault the report names, its code first.
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    private static function faultsIn(array $lines): array
    {
        $faults = [];

        foreach ($lines as $line) {
            if (str_starts_with($line, self::FAULT)) {
                $faults[] = substr($line, strlen(self::FAULT));
            }
        }

        return $faults;
    }

    /**
     * The sentence of one fault the script named, with its details.
     */
    private static function sentenceOf(string $fault): string
    {
        [$code, $first, $second] = explode(' ', "{$fault}  ", 3);
        $detail = trim("{$first} {$second}");

        return match ($code) {
            'link' => __('projects.folder_check.link', ['target' => $detail]),
            'mount' => __('projects.folder_check.mount', ['folder' => $detail]),
            'outside_git' => __('projects.folder_check.outside_git', ['folder' => $detail]),
            'name_clash' => __('projects.folder_check.name_clash', [
                'first' => $first,
                'second' => trim($second),
            ]),
            'not_writable' => __('projects.folder_check.not_writable', [
                'user' => $first,
                'folder' => trim($second),
            ]),
            default => __('projects.folder_check.missing'),
        };
    }
}
