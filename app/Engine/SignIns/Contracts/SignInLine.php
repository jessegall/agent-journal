<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Contracts;

/**
 * A service whose own program keeps a sign-in on the machine of a user, which one line in a terminal there takes over.
 */
interface SignInLine
{
    /**
     * The path of the shell part that knows the program: list_sign_ins prints a line with the user name and the server
     * of each sign-in, and print_key the key of the one on a line. The updater finds the part of a service it may look
     * for in the folder resources/sign-ins of the domain.
     */
    public function script(): string;

    /**
     * Whether the updater of the journal may look for a sign-in on its machine before anyone runs the line.
     */
    public function canBeLookedFor(): bool;

    /**
     * What the terminal says when the machine has no such sign-in.
     */
    public function nothingFound(): string;
}
