<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use Closure;

/**
 * A live prop's read that runs at most once a request, so the page that builds its layout from the prop and Inertia,
 * which sends it, share one read.
 *
 * @deprecated
 */
final class ReadOnce
{
    private bool $isRead = false;

    private mixed $value = null;

    public function __construct(private readonly Closure $read) {}

    public function __invoke(): mixed
    {
        if (! $this->isRead()) {
            $this->value = ($this->read)();
            $this->isRead = true;
        }

        return $this->value;
    }

    private function isRead(): bool
    {
        return (bool) ($this->isRead);
    }
}
