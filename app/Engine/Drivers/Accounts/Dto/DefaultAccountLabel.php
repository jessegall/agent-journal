<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * The name a provider's account gets when its owner gives none, and how many accounts have that name already.
 */
final class DefaultAccountLabel extends JournalDto
{
    public function __construct(
        public readonly string $base,
        public readonly int $taken,
    ) {}

    /**
     * '<Provider> account', which an account takes when none has it.
     */
    public static function baseOf(AccountProvider $provider): string
    {
        return __('core.engine.drivers.accounts.next_default_label.label', ['label' => $provider->label()]);
    }

    /**
     * The name with the next number when an account already has it.
     */
    public function label(): string
    {
        if ($this->taken === 0) {
            return $this->base;
        }

        return "{$this->base} ".($this->taken + 1);
    }
}
