<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Still\LeftOutNote;

/**
 * What came of one claimed screen: the kept file of it, or why there is none.
 */
final readonly class ScreenOutcome
{
    /**
     * @param  string  $screenId
     * @param  int  $tookMs
     * @param  bool  $isRemembered  whether the same screen is not tried again
     * @param  int  $fileSize
     * @param  list<LeftOutNote>  $leftOut
     * @param  int  $more
     * @param  Option<string>  $fileDigest
     * @param  Option<string>  $reason
     */
    public function __construct(
        public string $screenId,
        public int $tookMs,
        public bool $isRemembered = true,
        public int $fileSize = 0,
        public array $leftOut = [],
        public int $more = 0,
        public Option $fileDigest = new None(),
        public Option $reason = new None(),
    ) {}
}
