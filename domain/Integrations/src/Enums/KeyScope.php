<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far a key reaches at its service, as the service itself says.
 */
enum KeyScope: string
{
    use ComparesSelf;

    case Read = 'read';
    case Push = 'push';
    case Full = 'full';
    case Limited = 'limited';

    /**
     * How far it reaches, as a user reads it.
     */
    public function label(): string
    {
        return __("integrations.key_scope.{$this->value}");
    }
}
