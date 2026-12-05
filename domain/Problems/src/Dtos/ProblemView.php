<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use App\Actors\ActorReference;
use Domain\Problems\Enums\ProblemSection;
use Domain\Problems\Enums\ProblemSeverity;
use Illuminate\Http\Request;
use Spatie\LaravelData\Dto;

/**
 * What the console asks of the Open or Ignored list: the section, the severity filter, the page and the read key the
 * browser matches the answer by; every value is checked before any read.
 */
final class ProblemView extends Dto
{
    private const int READ_KEY_MAXIMUM = 64;

    public function __construct(
        public readonly ProblemSection $section,
        public readonly ProblemSeverity|null $severity,
        public readonly ProblemPage $page,
        public readonly string $readKey,
    ) {}

    public static function fromRequest(Request $request, ActorReference $viewer): self
    {
        $section = ProblemSection::tryFrom($request->string('problemSection')->toString());
        $section = $section === ProblemSection::Ignored ? $section : ProblemSection::Open;
        $severity = ProblemSeverity::tryFrom($request->string('problemSeverity')->toString());
        $list = $section->value.':'.($severity->value ?? 'all');

        $page = ProblemPage::fromCursor($list, $request->string('problemCursor')->toString(), $viewer);
        $readKey = $request->string('problemReadKey')->limit(self::READ_KEY_MAXIMUM, '')->toString();

        return new self(
            $section,
            $severity,
            $page,
            $readKey,
        );
    }
}
