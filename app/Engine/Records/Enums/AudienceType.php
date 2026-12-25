<?php

declare(strict_types=1);

namespace App\Engine\Records\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Records\Dto\Audience;

/**
 * With whom a record can be shared.
 */
enum AudienceType: string
{
    use ComparesSelf;

    case Actor = 'actor';
    case Project = 'project';

    /**
     * The audience of this type with the id.
     */
    public function audienceOf(string $id): Audience
    {
        return match ($this) {
            self::Actor => Audience::ofActor($id),
            self::Project => Audience::ofProject($id),
        };
    }
}
