<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Contracts;

use App\Deprecated\Drivers\Dtos\SignInChallenge;
use App\Deprecated\Drivers\Contracts\SignInProtocol;

/**
 * A sign-in the driver's own login runs, in a container of its image: it prints what the user approves, and a code the
 * user pastes back arrives in the answer file.
 *
 * @deprecated
 */
interface ContainerSignIn extends SignInProtocol
{
    /**
     * Where the code the user pastes appears inside the sign-in's container.
     */
    public const string REPLY_FILE = '/journal-sign-in/code';

    /**
     * The command that runs the driver's login.
     *
     * @return list<string>
     */
    public function command(): array;

    /**
     * The folder the driver's login writes its files to, mounted from the sign-in's own folder.
     */
    public function configFolder(): string;

    /**
     * What the user approves, read from the login's output; none until it printed it.
     */
    public function challengeFrom(string $output): SignInChallenge|null;

    /**
     * Whether the user pastes a code back into the login.
     */
    public function takesCode(): bool;
}
