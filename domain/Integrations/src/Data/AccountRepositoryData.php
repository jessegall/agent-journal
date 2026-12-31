<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Illuminate\Support\Carbon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A repository a connected account can read, as the repository picker shows it: a lock marks a private one.
 */
#[TypeScript]
final class AccountRepositoryData extends JournalData
{
    public function __construct(
        public readonly string $fullName,
        public readonly string $line,
        public readonly Icon $icon,
        public readonly bool $isReadOnly = false,
    ) {}

    /**
     * A repository as its service lists it: its full name, whether it is private, when it was updated and whether the
     * account may write to it.
     *
     * @param  ListedRepositoryData  $repository
     * @param  Icon  $publicIcon  the mark of one everybody reads
     * @return self
     */
    public static function listed(ListedRepositoryData $repository, Icon $publicIcon): self
    {
        $updated = __('integrations.account_repository.listed.updated', [
            'ago' => Carbon::parse($repository->updatedAt)->ago(),
        ]);

        $line = self::lineOf($repository->isPrivate, $updated);
        $icon = $repository->isPrivate ? Icon::Lock : $publicIcon;

        return new self($repository->fullName, $line, $icon, ! $repository->canPush);
    }

    /**
     * The line under a repository's name: whether it is private, and when it was updated.
     */
    private static function lineOf(bool $isPrivate, string $updated): string
    {
        if ($isPrivate) {
            return __('integrations.account_repository.line', ['updated' => $updated]);
        }

        return ucfirst($updated);
    }
}
