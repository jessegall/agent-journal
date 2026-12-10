<?php

declare(strict_types=1);

namespace Domain\Profiles\Values;

use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Support\Values\Concerns\SerializesAsText;
use App\Deprecated\Support\Values\Contracts\StringValue;

/** Identifies the profile whose stored revisions, drafts and settings are managed. 
 * @deprecated
 */
final readonly class ProfileKey implements StringValue
{
    use SerializesAsText;

    private function __construct(public StartProfileKey $start) {}

    public static function fromString(string $text): self
    {
        return new self(StartProfileKey::fromString($text));
    }

    public function __toString(): string
    {
        return (string) $this->start;
    }
}
