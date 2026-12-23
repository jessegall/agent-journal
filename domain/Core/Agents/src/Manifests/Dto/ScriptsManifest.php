<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Manifests\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The scripts a JSON manifest declares by their name, and the package manager it asks for.
 */
final class ScriptsManifest extends JournalDto
{
    /**
     * @param  mixed  $scripts  the scripts by their name; anything else than a list of them counts as none
     * @param  Option<mixed>  $packageManager  with its version, such as pnpm@9.1.0
     */
    public function __construct(
        public readonly mixed $scripts = [],
        public readonly Option $packageManager = new None(),
    ) {}

    /**
     * The manifest in the text; an empty one for a text that is no JSON object.
     */
    public static function read(string $text): self
    {
        if (! str_starts_with(ltrim($text), '{') || ! json_validate($text)) {
            return new self();
        }

        return self::from(json_decode($text, true));
    }

    /**
     * The names of the scripts a person runs, without those that run by themselves before or after another step.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $names = array_map(strval(...), array_keys(is_array($this->scripts) ? $this->scripts : []));

        return array_values(array_filter($names, static fn (string $name): bool => ! self::isHook($name)));
    }

    /**
     * The name of the package manager, without its version; none when it asks for none.
     *
     * @return Option<string>
     */
    public function managerName(): Option
    {
        return $this->packageManager->filter(is_string(...))
            ->map(static fn (string $named): string => explode('@', $named)[0]);
    }

    /**
     * Whether the script runs by itself around another step.
     */
    private static function isHook(string $name): bool
    {
        return preg_match('/^(pre|post)[-a-z]/', $name) === 1 || $name === 'prepare';
    }
}
