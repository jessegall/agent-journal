<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use RuntimeException;
use Throwable;

/**
 * A change the journal refuses for a reason the one who made the request can read and act on. It has a code, its message, and the
 * form field it is about when there is one.
 */
abstract class DomainRefusal extends RuntimeException
{
    /**
     * @param  string  $refusal
     * @param  string  $message
     * @param  Option<string>|string  $field
     * @param  Option<Throwable>|Throwable  $previous
     */
    final protected function __construct(
        public readonly string $refusal,
        string $message,
        private readonly Option|string $field = new None(),
        Option|Throwable $previous = new None(),
    ) {
        parent::__construct($message, previous: Option::ensure($previous)->getOrElse(null));
    }

    /**
     * The form field the refusal is about; none when it is about the whole change.
     *
     * @return Option<string>
     */
    public function field(): Option
    {
        return Option::ensure($this->field);
    }
}
