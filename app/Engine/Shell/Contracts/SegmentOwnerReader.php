<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Options\Option;
use SensitiveParameter;

/**
 * Says whose command a segment of a shell line or a process is, to a program that shows the token it was given with it.
 */
interface SegmentOwnerReader
{
    /**
     * The actor that runs the segment itself; none when the token was not made for it, or a native child runs it.
     *
     * @param  string  $segmentId
     * @param  string  $token
     * @return Option<string>
     */
    public function ownerOf(string $segmentId, #[SensitiveParameter] string $token): Option;
}
