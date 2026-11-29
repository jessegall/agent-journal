<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Contracts;

use App\Connections\Integrations\OperationInput;

/**
 * Module-local PHP that carries out one operation a manifest cannot declare; it is bound only once its code is
 * approved, and an operation has either a declared action or a handler, never both.
 */
interface ModuleHandler
{
    /**
     * Carries out the operation with the borrowed access token and answers its typed public fields.
     *
     * @return array<string, string|int|bool>
     */
    public function handle(OperationInput $input, #[\SensitiveParameter] string $accessToken): array;
}
