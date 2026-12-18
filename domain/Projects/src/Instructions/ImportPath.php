<?php

declare(strict_types=1);

namespace Domain\Projects\Instructions;

use App\Engine\Instructions\Exceptions\InstructionRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The path an import names, resolved from the folder of the file that holds it to a path from the project's root.
 */
final readonly class ImportPath
{
    /**
     * The journal folder.
     */
    private const string JOURNAL_FOLDER = '.journal';

    public function __construct(public string $value, public bool $isOutside) {}

    /**
     * The target resolved from the folder, or from the project's root without one; outside when it escapes the root or
     * names an absolute path.
     *
     * @param  string  $target
     * @param  Option<string>  $folder
     * @return self
     */
    public static function resolve(string $target, Option $folder = new None()): self
    {
        $joined = $folder->map(static fn (string $parent): string => "{$parent}/{$target}")->getOrElse($target);
        $isAbsolute = str_starts_with($target, '/') || str_starts_with($target, '~');

        foreach (self::normalised($joined) as $path) {
            return new self($path, $isAbsolute);
        }

        return new self($target, true);
    }

    /**
     * The path without its empty, current and parent names; none when a parent name escapes the root.
     *
     * @param  string  $joined
     * @return Option<string>
     */
    private static function normalised(string $joined): Option
    {
        $names = [];

        foreach (explode('/', $joined) as $name) {
            $isParent = $name === '..';
            $isPlainName = Option::fromValue($name)->isDefined() && $name !== '.' && ! $isParent;

            $escapesRoot = $isParent && $names === [];

            if ($escapesRoot) {
                return None::create();
            }

            if ($isParent) {
                array_pop($names);
            } elseif ($isPlainName) {
                $names[] = $name;
            }
        }

        return new Some(implode('/', $names));
    }

    /**
     * Refuses a path outside the folder, one of the program's private files or the journal's folder, and a file already
     * on the chain, naming the chain.
     *
     * @param  list<string>  $chain
     * @param  list<string>  $imported
     * @param  list<string>  $privateFiles
     * @return void
     */
    public function assertReadable(array $chain, array $imported, array $privateFiles): void
    {
        if ($this->isOutside) {
            throw InstructionRefused::importRefused($chain, __('core.instructions.import_reason.outside'));
        }

        if ($this->isPrivate($privateFiles)) {
            throw InstructionRefused::importRefused($chain, __('core.instructions.import_reason.private'));
        }

        if (in_array($this->value, $imported, true)) {
            throw InstructionRefused::importRefused($chain, __('core.instructions.import_reason.cycle'));
        }
    }

    /**
     * Whether it is private.
     *
     * @param  list<string>  $privateFiles
     * @return bool
     */
    private function isPrivate(array $privateFiles): bool
    {
        return $this->isPrivateFile($privateFiles) || str_starts_with($this->value, self::JOURNAL_FOLDER.'/');
    }

    /**
     * Whether it is private file.
     *
     * @param  list<string>  $privateFiles
     * @return bool
     */
    private function isPrivateFile(array $privateFiles): bool
    {
        return in_array(basename($this->value), $privateFiles, true);
    }
}
