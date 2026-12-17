<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Who can see a repository the journal creates.
 */
enum RepositoryVisibility: string
{
    use ComparesSelf;

    case Private = 'private';
    case Public = 'public';

    /**
     * What a person calls it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Private => __('integrations.repository_visibility.private'),
            self::Public => __('integrations.repository_visibility.public'),
        };
    }

    /**
     * Whether only people given access can see the repository.
     */
    public function isPrivate(): bool
    {
        return $this->is(self::Private);
    }
}
