<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Entries\Attributes;

use App\Deprecated\Drivers\Hooks\Enums\HookEvent;
use Attribute;
use Tests\Deprecated\Support\Entries\Contracts\NamesEntry;
use Tests\Deprecated\Support\Entries\JournalHook;

/**
 * A hook moment of one driver protocol a test class is the one test of.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class TestsHook implements NamesEntry
{
    /**
     * @param  string  $protocol  an adapter's hookProtocol(), such as DefaultDrivers::CLAUDE_CODE
     */
    public function __construct(public string $protocol, public HookEvent|JournalHook $moment) {}

    public function entryName(): string
    {
        return "{$this->protocol} {$this->moment->value}";
    }
}
