<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use LogicException;
use Override;
use Tests\PageActions\PressesPageActions;
use Tests\Support\Attributes\WalkerTest;

/**
 * Every step that makes the first account of a journal, opened from the others.
 */
#[WalkerTest]
final class FirstAccountPageSwitchTest extends PageSwitchTestCase
{
    use PressesPageActions;

    /**
     * The steps that make the first account.
     */
    private const array FIRST_STEPS = ['setup', 'setup/code', 'setup/email', 'setup/name', 'setup/password'];

    #[Override]
    protected static function opens(string $address): bool
    {
        return in_array($address, self::FIRST_STEPS, true);
    }

    #[Override]
    protected function openJournal(string $address): void
    {
        if ($address === 'setup/code') {
            config(['journal.setup_code' => 'the-code-of-the-installer']);
        }
    }

    #[Override]
    protected function canBeShown(string $address): bool
    {
        return $this->get($address)->isOk();
    }

    #[Override]
    protected function recordAt(string $address, array $records): string
    {
        throw new LogicException("No step has a record in its address: {$address}.");
    }
}
