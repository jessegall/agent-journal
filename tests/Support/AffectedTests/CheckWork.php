<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * What a check of a change did to pick its tests, in counts and never in time, and what of it is too much.
 */
final readonly class CheckWork
{
    /**
     * The most requests to the store when nothing is parsed: three for every 4,000 files, and a few for the check itself.
     */
    public const int MOST_REQUESTS = 25;

    /**
     * The most requests each parsed file adds: its lock taken and let go, and its facts written.
     */
    public const int REQUESTS_FOR_PARSED_FILE = 4;

    /**
     * The most programs a check starts beside Git: its tests in PHP and of the frontend, the code rules and two checks of
     * types, or two that make the databases of a run with workers.
     */
    public const int MOST_PROGRAMS = 6;

    /**
     * @param  int  $read  the files whose facts it read
     * @param  int  $parsed  the files it parsed, as their facts were not kept
     * @param  int  $parsedAgain  those of them the check before it in this copy had read already
     * @param  int  $kept  the versions of files the store held facts of when it began
     * @param  int  $requests  the requests to the store
     * @param  int  $programs  the programs it started beside Git
     * @param  string  $coldReason  why the store could not hold the facts, blank when it could
     * @param  bool  $isWholeTree  whether it reads a code base that many share, of which a change is a small part
     */
    public function __construct(
        public int $read,
        public int $parsed,
        public int $parsedAgain,
        public int $kept,
        public int $requests,
        public int $programs,
        public string $coldReason,
        public bool $isWholeTree = true,
    ) {}

    /**
     * The same work with the programs that were started after the code was read.
     */
    public function withPrograms(int $programs): self
    {
        return new self(
            $this->read,
            $this->parsed,
            $this->parsedAgain,
            $this->kept,
            $this->requests,
            $programs,
            $this->coldReason,
            $this->isWholeTree,
        );
    }

    /**
     * The one line a check ends with.
     */
    public function line(): string
    {
        $line = "Work: {$this->read} files read, {$this->parsed} parsed, {$this->requests} requests to the store, "
            ."{$this->programs} programs started.";

        return $this->coldReason === '' ? $line : "{$line} A cold start: {$this->coldReason}.";
    }

    /**
     * What the check did too much of, each with its numbers; none when all is well.
     *
     * @return list<string>
     */
    public function faults(int $formatters = 0): array
    {
        $mostRequests = self::MOST_REQUESTS + self::REQUESTS_FOR_PARSED_FILE * $this->parsed;
        $mostPrograms = self::MOST_PROGRAMS + $formatters;
        $isCold = $this->coldReason !== '';

        return array_keys(array_filter([
            "{$this->parsedAgain} files were parsed that the check before this one had read unchanged" => ! $isCold && $this->parsedAgain > 0,
            "{$this->parsed} of {$this->read} files were parsed, while the store holds {$this->kept} versions of files" => $this->isWholeTree && ! $isCold && $this->parsed * 2 > $this->read,
            "{$this->requests} requests went to the store, where {$mostRequests} are the most" => $this->requests > $mostRequests,
            "{$this->programs} programs were started, where {$mostPrograms} are the most" => $this->programs > $mostPrograms,
        ]));
    }
}
