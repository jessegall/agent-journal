<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos\Support;

use App\Actors\ActorReference;
use App\Support\Resolver\RecordPage;
use Carbon\CarbonImmutable;
use Domain\Problems\Dtos\ProblemHistoryView;
use Domain\Problems\Dtos\ProblemPage;
use Domain\Problems\Dtos\ProblemView;
use Domain\Problems\Enums\ProblemSection;
use Domain\Problems\Enums\ProblemSeverity;

/**
 * One page of one console list an owner reads: its section, its severity when one is chosen, and for the Fixed
 * group the day it is cut at.
 *
 * @deprecated
 */
final readonly class ProblemListSelection
{
    private function __construct(
        public ActorReference $owner,
        public ProblemSection $section,
        public RecordPage $page,
        public ProblemSeverity|null $severity,
        public CarbonImmutable|null $time,
        public bool $isBefore,
    ) {}

    public static function ofConsole(ActorReference $owner, ProblemView $view): self
    {
        return new self($owner, $view->section, self::recordPageOf($view->page), $view->severity, null, false);
    }

    public static function ofHistory(ActorReference $owner, ProblemHistoryView $view): self
    {
        $page = self::recordPageOf($view->page);

        return new self($owner, $view->section, $page, null, $view->startOfDay(), $view->isOlder);
    }

    private static function recordPageOf(ProblemPage $page): RecordPage
    {
        return new RecordPage(intdiv($page->offset, ProblemPage::SIZE) + 1, ProblemPage::SIZE);
    }
}
