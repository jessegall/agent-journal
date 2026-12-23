<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Illuminate\Support\Str;

/**
 * Why a run failed, in a few words.
 */
final class FailureData extends JournalData
{
    /**
     * The most characters a run keeps of it.
     */
    private const int REASON_LIMIT = 200;

    public function __construct(public readonly string $reason) {}

    /**
     * The failure for the reason, cut to the length a run keeps.
     */
    public static function because(string $reason): self
    {
        return new self(Str::limit($reason, self::REASON_LIMIT));
    }
}
