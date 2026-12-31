<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Enums\PluginSourceType;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * Where the files of a release to stage come from: the key of an included plugin, the name of a folder in the imports
 * folder, or an https repository with a tag or branch, an exact commit, or both when the one must still point at the other.
 */
final class StagePluginReleaseData extends CommandData
{
    /**
     * @param  PluginSourceType  $source
     * @param  string  $location  the plugin key, the folder name or the repository address
     * @param  Option<string>  $revision  the tag or branch of a repository; none to fetch the commit itself
     * @param  Option<string>  $commit  the full commit of a repository; none to take the one the tag or branch points at
     */
    public function __construct(
        public readonly PluginSourceType $source,
        #[Trimmed]
        #[Max(380)]
        public readonly string $location,
        #[Max(120), Regex('/^[A-Za-z0-9][A-Za-z0-9._+\/-]*$/')]
        public readonly Option $revision,
        #[Regex('/^[0-9a-f]{40}$/')]
        public readonly Option $commit,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  PluginSourceType  $source
     * @param  string  $location
     * @param  string|Option<string>|null  $revision
     * @param  string|Option<string>|null  $commit
     * @return static
     */
    public static function new(
        PluginSourceType $source,
        string $location,
        string|Option|null $revision = null,
        string|Option|null $commit = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The same source at the exact commit.
     */
    public function atCommit(string $commit): self
    {
        return clone ($this, ['commit' => new Some($commit)]);
    }

    /**
     * The source as a plugin keeps where it was added from.
     */
    public function origin(): string
    {
        return "{$this->source->value}:{$this->location}";
    }

    /**
     * Whether a plugin added from the origin comes from this source; `.git` behind an address makes no difference.
     */
    public function isAt(string $origin): bool
    {
        return self::plainOriginOf($origin) === self::plainOriginOf($this->origin());
    }

    /**
     * The origin without a closing slash or `.git`.
     */
    private static function plainOriginOf(string $origin): string
    {
        return Str::chopEnd(rtrim($origin, '/'), '.git');
    }
}
