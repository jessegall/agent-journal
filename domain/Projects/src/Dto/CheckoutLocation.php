<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Enums\CheckoutRole;

/**
 * How a child agent holds a share of another actor's checkout: its role, the run of a native child, and the inbox of a
 * journal child agent's assignment.
 */
final class CheckoutLocation extends JournalDto
{
    /**
     * @param  CheckoutRole  $role
     * @param  Option<string>  $occurrence
     * @param  Option<string>  $assignmentInboxId
     */
    private function __construct(
        public readonly CheckoutRole $role,
        public readonly Option $occurrence,
        public readonly Option $assignmentInboxId,
    ) {}

    /**
     * A native child's share for one of its runs.
     */
    public static function native(string $occurrence): self
    {
        return new self(CheckoutRole::Native, Some::create($occurrence), None::create());
    }

    /**
     * A journal child agent's share that only reads, for its assignment.
     */
    public static function reader(string $assignmentInboxId): self
    {
        return new self(CheckoutRole::Reader, None::create(), Some::create($assignmentInboxId));
    }
}
