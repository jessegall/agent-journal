<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

/**
 * One file with findings: how many there are, how many of each rule, and the first of them.
 */
final readonly class FindingFile
{
    /**
     * @param  string  $path
     * @param  string  $folder
     * @param  int  $findings
     * @param  array<array-key, int>  $rules  how many of each rule, the most first
     * @param  string  $firstId
     */
    public function __construct(
        public string $path,
        public string $folder,
        public int $findings,
        public array $rules,
        public string $firstId,
    ) {}
}
