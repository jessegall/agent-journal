<?php

declare(strict_types=1);

namespace App\Engine\Utils\Contracts;

/**
 * Gives one answer.
 *
 * @template-covariant Answer
 */
interface Reader
{
    /**
     * Gives the answer.
     *
     * @return Answer
     */
    public function read(): mixed;
}
