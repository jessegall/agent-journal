<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Problems\Enums\ProblemSection;
use App\Problems\Enums\ProblemSeverity;
use App\Support\ActorReference;
use Illuminate\Http\Request;

/**
 * What the console asks of the Open or Ignored list: the section, the severity filter, the page and the read key the
 * browser matches the answer by; every value is checked before any read.
 */
final readonly class ProblemView
{
    private const int READ_KEY_MAXIMUM = 64;

    public function __construct(
        public ProblemSection $section,
        public ProblemSeverity|null $severity,
        public ProblemPage $page,
        public string $readKey,
    ) {}

    public static function fromRequest(Request $request, ActorReference $viewer): self
    {
        $section = ProblemSection::tryFrom($request->string('problemSection')->toString());
        $section = $section === ProblemSection::Ignored ? $section : ProblemSection::Open;
        $severity = ProblemSeverity::tryFrom($request->string('problemSeverity')->toString());
        $list = $section->value.':'.($severity->value ?? 'all');

        return new self(
            $section,
            $severity,
            ProblemPage::fromCursor($list, $request->string('problemCursor')->toString(), $viewer),
            $request->string('problemReadKey')->limit(self::READ_KEY_MAXIMUM, '')->toString(),
        );
    }
}
