<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a loan is refused.
 */
final class LoanRefused extends DomainRefusal
{
    /**
     * The refusal for returning a loan that another has.
     */
    public static function notHeld(): self
    {
        return new self('test_library_loan.not_held', __('test_library_loans.refused.not_held'));
    }

    /**
     * The refusal for giving a loan that nobody asked to have returned.
     */
    public static function notRequested(): self
    {
        return new self('test_library_loan.not_requested', __('test_library_loans.refused.not_requested'));
    }

    /**
     * The refusal for a priority outside the scale.
     */
    public static function priorityOutOfRange(): self
    {
        return new self('test_library_loan.priority', __('test_library_loans.refused.priority'));
    }

    /**
     * The refusal for a pause reason longer than a loan keeps.
     */
    public static function reasonTooLong(): self
    {
        return new self('test_library_loan.reason_too_long', __('test_library_loans.refused.reason_too_long'));
    }

    /**
     * The refusal for giving a loan that another has.
     */
    public static function taken(): self
    {
        return new self('test_library_loan.taken', __('test_library_loans.refused.taken'));
    }
}
