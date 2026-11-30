<?php

declare(strict_types=1);

namespace App\Web\Values;

use Illuminate\Http\Request;

final readonly class WindowVisitState
{
    /** @param array<string, WindowState> $windows */
    public function __construct(public string|null $active, private array $windows) {}

    public function stateFor(string $instance): WindowState
    {
        return $this->windows[$instance] ?? new WindowState([], []);
    }

    public function attachTo(Request $request): void
    {
        $request->attributes->set(self::class, $this);
    }

    public static function ofVisit(Request $request): self
    {
        $state = $request->attributes->get(self::class);

        if ($state instanceof self) {
            return $state;
        }

        return new self(null, []);
    }
}
