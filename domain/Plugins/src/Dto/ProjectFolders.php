<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Support\FolderPatterns;
use Override;
use stdClass;

/**
 * The folders of a project a plugin checks and those it leaves out.
 */
final class ProjectFolders extends JournalDto implements InstanceComparator
{
    use ComparesInstances;

    /**
     * The names of both lists in what a plugin prints and in its settings file.
     */
    private const string CHECKED_FIELD = 'paths';

    private const string LEFT_OUT_FIELD = 'exclude';

    /**
     * @param  list<string>  $checked  empty for the whole project
     * @param  list<string>  $leftOut
     */
    public function __construct(public readonly array $checked, public readonly array $leftOut) {}

    /**
     * The folders a plugin printed as JSON; none when it printed something else.
     *
     * @param  string  $printed
     * @return Option<self>
     */
    public static function fromPrinted(string $printed): Option
    {
        $fields = json_decode($printed, true);

        if (! is_array($fields) || ! isset($fields[self::CHECKED_FIELD], $fields[self::LEFT_OUT_FIELD])) {
            return new None();
        }

        return new Some(new self(
            self::textsOf($fields[self::CHECKED_FIELD]),
            self::textsOf($fields[self::LEFT_OUT_FIELD]),
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function equals(InstanceComparator $other): bool
    {
        return $other instanceof self && $this->checked === $other->checked && $this->leftOut === $other->leftOut;
    }

    /**
     * Whether every folder of both lists stays inside the project, and neither list is too long.
     */
    public function areInProject(): bool
    {
        return new FolderPatterns($this->checked)->areInProject() && new FolderPatterns($this->leftOut)->areInProject();
    }

    /**
     * Whether nothing is checked and nothing left out by name.
     */
    public function isEmpty(): bool
    {
        return $this->checked === [] && $this->leftOut === [];
    }

    /**
     * Those of the paths that are left to check.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function pathsToCheck(array $paths): array
    {
        return new FolderPatterns($this->leftOut)->pathsOutside($this->pathsChecked($paths));
    }

    /**
     * Those of the paths in the checked folders, also when they are left out.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function pathsChecked(array $paths): array
    {
        if ($this->checked === []) {
            return $paths;
        }

        return new FolderPatterns($this->checked)->pathsIn($paths);
    }

    /**
     * The settings file with these folders in place of its own; every other setting stays as it is.
     */
    public function writtenIn(string $settings): string
    {
        $decoded = json_decode($settings);
        $fields = $decoded instanceof stdClass ? $decoded : new stdClass();

        $fields->{self::CHECKED_FIELD} = $this->checked;
        $fields->{self::LEFT_OUT_FIELD} = $this->leftOut;

        return (string) json_encode($fields, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * The texts among the values, each once.
     *
     * @param  mixed  $values
     * @return list<string>
     */
    private static function textsOf(mixed $values): array
    {
        return array_values(array_unique(array_filter((array) $values, is_string(...))));
    }
}
