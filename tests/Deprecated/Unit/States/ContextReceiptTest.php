<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\States;

use App\Deprecated\States\Dtos\ContextReceipt;
use Tests\Deprecated\TestCase;

/**
 * A context line counts as held only when the reply the driver received carries its words whole, as plain text or as
 * the JSON the reply encodes them in; a reply that left it out or cut it short does not hold it.
 */
final class ContextReceiptTest extends TestCase
{
    private const string WORDS = 'Your commands run in "/projects/orchard" now.';

    public function test_a_reply_holding_the_encoded_line_holds_it(): void
    {
        $reply = (string) json_encode(['hookSpecificOutput' => ['additionalContext' => self::WORDS]]);

        $this->assertTrue(new ContextReceipt(self::WORDS, 'folder')->isHeldBy($reply));
    }

    public function test_a_reply_that_cut_the_line_short_does_not_hold_it(): void
    {
        $reply = (string) json_encode(['additionalContext' => substr(self::WORDS, 0, 20)]);

        $this->assertFalse(new ContextReceipt(self::WORDS, 'folder')->isHeldBy($reply));
        $this->assertFalse(new ContextReceipt(self::WORDS, 'folder')->isHeldBy(''));
    }
}
