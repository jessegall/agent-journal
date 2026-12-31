<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;

/**
 * Where work on a project is done: in one of its checkouts, or in the folder on a machine it is linked to.
 */
final readonly class WorkingFolder
{
    /**
     * @param  string  $projectId
     * @param  Option<string>  $checkoutId  none for the linked folder
     */
    public function __construct(public string $projectId, public Option $checkoutId = new None()) {}

    /**
     * Whether both are the same checkout, or the linked folder of the same project.
     */
    public function equals(self $other): bool
    {
        return $this->projectId === $other->projectId && $this->checkoutId->isSameAs($other->checkoutId);
    }

    /**
     * Whether its checkout is one of the project's, or for the linked folder whether the project is linked to one.
     *
     * @param  Closure(string, string): bool  $holdsCheckout  by the project and the checkout
     * @param  Closure(string): bool  $isLinked  by the project
     * @return bool
     */
    public function isFound(Closure $holdsCheckout, Closure $isLinked): bool
    {
        return $this->checkoutId
            ->map(fn (string $checkoutId): bool => $holdsCheckout($this->projectId, $checkoutId))
            ->getOrCall(fn (): bool => $isLinked($this->projectId));
    }
}
