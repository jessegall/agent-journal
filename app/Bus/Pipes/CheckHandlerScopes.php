<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Bus\CommandDeclarations;
use App\Bus\Contracts\Pipe;
use App\Support\Resolver\Authentication;
use App\Support\Resolver\ResolverFactory;

/**
 * Checks the scopes every handler declares for its resolvers against its command when the commands compile, so a
 * misspelled or renamed command property fails the build instead of a request.
 */
final readonly class CheckHandlerScopes implements Pipe
{
    public function handle(CommandDeclarations $declarations): CommandDeclarations
    {
        foreach ($declarations->commands as $declared) {
            $entries = [
                'command' => $declared->command,
                'authentication' => Authentication::class,
            ];

            ResolverFactory::checkScopes($declared->handler, $entries);
        }

        return $declarations;
    }
}
