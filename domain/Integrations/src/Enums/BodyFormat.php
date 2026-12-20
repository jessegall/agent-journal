<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How the body of a request is written: not at all, as JSON, or as a form.
 */
enum BodyFormat: string
{
    use ComparesSelf;

    case None = 'none';
    case Json = 'json';
    case Form = 'form';
}
