<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Enums\ScalarType;
use App\Bus\Routines\Exceptions\RoutineReceiptUncertain;
use Closure;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class RoutineCommandScope
{
    public const array DECISION = [ScalarType::Boolean->value];

    private ReceiptKey|null $active = null;

    public function __construct(private readonly RoutineReceiptStore $receipts) {}

    /**
     * @param  Closure(): void  $work
     */
    public function within(ReceiptKey $key, Closure $work): void
    {
        if ($this->active !== null) {
            throw RoutineReceiptUncertain::forAction($key->identity);
        }

        $this->active = $key;

        try {
            $work();
        } finally {
            $this->active = null;
        }
    }

    public function recordDecision(object $command, bool $isAccepted): void
    {
        $key = $this->active;

        if ($this->hasMatchingCommandKey($key, $command)) {
            $this->receipts->put($key, self::DECISION, $isAccepted);
        }
    }

    /** @phpstan-assert-if-true !=null $key */
    private function hasMatchingCommandKey(\App\Bus\Routines\ReceiptKey|null $key, object $command): bool
    {
        return $key !== null && $key->command->name === $command::class;
    }
}
