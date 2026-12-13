<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Illuminate\Support\Carbon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A repository the connected GitHub account can read, as the repository picker shows it.
 */
#[TypeScript]
final class GithubRepositoryData extends JournalData
{
    public function __construct(
        public readonly string $fullName,
        public readonly string $line,
    ) {}

    /**
     * A repository as GitHub lists it: its full name, whether it is private and when it was updated.
     *
     * @param  array{full_name: string, private: bool, updated_at: string}  $repository
     * @return self
     */
    public static function fromArray(array $repository): self
    {
        $updated = __('integrations.github_repository.from_array.updated', ['ago' => Carbon::parse($repository['updated_at'])->ago()]);

        return new self($repository['full_name'], self::lineOf($repository['private'], $updated));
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
