<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Illuminate\Support\Carbon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A repository the connected GitHub account can read, as the repository picker shows it: a lock marks a private one.
 */
#[TypeScript]
final class GithubRepositoryData extends JournalData
{
    public function __construct(
        public readonly string $fullName,
        public readonly string $line,
        public readonly Icon $icon,
        public readonly bool $isReadOnly = false,
    ) {}

    /**
     * A repository as GitHub lists it: its full name, whether it is private, when it was updated and whether the account
     * may write to it.
     *
     * @param  array{full_name: string, private: bool, updated_at: string, can_push?: bool}  $repository
     * @return self
     */
    public static function fromArray(array $repository): self
    {
        $updated = __('integrations.github_repository.from_array.updated', [
            'ago' => Carbon::parse($repository['updated_at'])->ago(),
        ]);

        $line = self::lineOf($repository['private'], $updated);
        $icon = self::iconOf($repository['private']);

        return new self($repository['full_name'], $line, $icon, ! ($repository['can_push'] ?? true));
    }

    /**
     * The mark of a repository: a lock for a private one, GitHub's own for any other.
     */
    private static function iconOf(bool $isPrivate): Icon
    {
        if ($isPrivate) {
            return Icon::Lock;
        }

        return Icon::Github;
    }

    /**
     * The line under a repository's name: whether it is private, and when it was updated.
     */
    private static function lineOf(bool $isPrivate, string $updated): string
    {
        if ($isPrivate) {
            return __('integrations.github_repository.line_of', ['updated' => $updated]);
        }

        return ucfirst($updated);
    }
}
