<?php

declare(strict_types=1);

namespace App\Engine\Secrets;

use App\Engine\Options\Option;
use App\Engine\Secrets\Contracts\SecretStorage;
use Closure;
use Illuminate\Database\DatabaseManager;

/**
 * Makes the staged seal of one command.
 */
final readonly class StagedSeals
{
    public function __construct(private SecretStorage $secrets, private DatabaseManager $database) {}

    /**
     * The staged seal of what the closure makes.
     *
     * @template TMade
     *
     * @param  Closure(Closure(string, string): string): Option<TMade>  $make
     * @return StagedSeal<TMade>
     */
    public function of(Closure $make): StagedSeal
    {
        return new StagedSeal($this->secrets, $this->database->connection(), $make);
    }
}
