<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Bus\Data\ChainData;
use App\Engine\Data\JournalData;
use Illuminate\Support\Str;

/**
 * Why a run failed or was stopped, in a few words.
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

    /**
     * The end of a chain the automation took part in, which would set it off again and again.
     */
    public static function ownDoing(): self
    {
        return new self(__('automation.run.own_doing'));
    }

    /**
     * The end of a chain that got as long as a chain may get.
     */
    public static function chainTooLong(): self
    {
        return new self(__('automation.run.chain_too_long', ['count' => ChainData::LIMIT]));
    }
}
