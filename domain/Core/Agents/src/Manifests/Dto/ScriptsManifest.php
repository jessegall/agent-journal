<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Manifests\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * The scripts and package runner a JSON manifest declares.
 */
final class ScriptsManifest extends JournalDto
{
    /**
     * @param  mixed  $scripts  the scripts by their name; anything else than a list of them counts as none
     * @param  Option<mixed>  $packageRunner  with its version, such as pnpm@9.1.0
     */
    public function __construct(
        public readonly mixed $scripts = [],
        #[MapInputName('packageManager')]
        public readonly Option $packageRunner = new None(),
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
     * The script names that can be shown as single command arguments.
     *
     * @return list<string>
     */
    public function names(): array
    {
        if (! is_array($this->scripts) || array_is_list($this->scripts)) {
            return [];
        }

        $names = array_keys($this->scripts);

        return array_values(array_filter($names, self::isName(...)));
    }

    /**
     * The name of the declared package runner without its version.
     *
     * @return Option<string>
     */
    public function runnerName(): Option
    {
        return $this->packageRunner->filter(is_string(...))
            ->map(static fn (string $named): string => explode('@', $named)[0]);
    }

    /**
     * Whether a script name is a plain argument and cannot be mistaken for an option.
     */
    private static function isName(string|int $name): bool
    {
        return is_string($name) && preg_match('/^[\w@][\w:.\/@+-]{0,59}$/D', $name) === 1;
    }
}
