<?php

declare(strict_types=1);

namespace Domain\Profiles\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Attributes\PlaceholderKey;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Profiles\Support\AddressPermission;
use Override;

/**
 * Whether the agent opens addresses itself or requests them, as a sentence.
 */
#[PlaceholderKey('profile.address_permission')]
final readonly class AddressPermissionPlaceholder implements InstructionPlaceholder
{
    public function __construct(private AddressPermission $permission) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('profiles.instructions.placeholders.address_permission');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueFor(Actor $actor): Option
    {
        if ($this->permission->includes($actor)) {
            return new Some(__('profiles.instructions.address_permission.on'));
        }

        return new Some(__('profiles.instructions.address_permission.off'));
    }
}
