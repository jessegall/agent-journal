<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

use App\Engine\Options\Option;
use RuntimeException;
use Throwable;

/**
 * A change the journal refuses for a reason the one who made the request can read and act on. It has a code, its message, and the
 * form field it is about when there is one.
 */
abstract class DomainRefusal extends RuntimeException
{
    final protected function __construct(
        public readonly string $refusal,
        string $message,
        private readonly string|null $field = null,
        Throwable|null $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }

    /**
     * The form field the refusal is about; none when it is about the whole change.
     *
     * @return Option<string>
     */
    public function field(): Option
    {
        return Option::fromValue($this->field);
    }
}
