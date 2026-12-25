<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\SignIns\Contracts\SignInLine;
use SensitiveParameter;

/**
 * One sign-in of a machine that somebody takes over there with a line.
 */
final class MachineLogin extends JournalDto
{
    /**
     * @param  SignInLine  $service
     * @param  string  $serviceName
     * @param  string  $address  where the script sends the sign-in to
     * @param  string  $code  the one-time code it is taken with
     * @param  int  $number  which sign-in of the program it is, counted from 1
     */
    public function __construct(
        public readonly SignInLine $service,
        public readonly string $serviceName,
        public readonly string $address,
        #[SensitiveParameter]
        public readonly string $code,
        public readonly int $number = 1,
    ) {}
}
