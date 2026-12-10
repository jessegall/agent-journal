<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * A third GitHub sign-in while two still run in the same session: cancel one of them or start again later.
 *
 * @deprecated
 */
final class GithubDeviceAttemptsFull extends ConflictHttpException
{
    public static function over(int $limit): self
    {
        return new self("At most {$limit} GitHub sign-ins run at once. Cancel one of them and start again.");
    }
}
