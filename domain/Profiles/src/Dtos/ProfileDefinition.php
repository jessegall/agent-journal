<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Sessions\Concerns\IncludesProfileContent;
use App\Sessions\Data\ProfileSnapshot;
use App\Sessions\Dtos\ProfileContent;
use App\Sessions\Support\StartProfileKey;
use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Dto;

/**
 * What an owner activates for one profile: its stable key, label and the content of its next revision, its start
 * policy included. A null skill allowlist means every applicable skill; an empty one means none.
 *
 * @deprecated
 */
final class ProfileDefinition extends Dto
{
    use IncludesProfileContent;

    public function __construct(
        public readonly StartProfileKey $key,
        public readonly string $label,
        public readonly ProfileContent $content,
        public readonly string $description = '',
    ) {}

    /**
     * Whether this definition configures the profile differently from the revision it would follow: its key, label and
     * revision name it, and the origin of its start policy and whether a start awaits review do not configure it.
     */
    public function differsFrom(ProfileSnapshot $active): bool
    {
        return ! Reflector::propertiesMatch($this->content, $active->content, ['start.origin']);
    }
}
