<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Names the method, constant or class each line of a file belongs to: the one a comment stands above, or else the one the
 * line is in.
 */
final readonly class DeclarationReader
{
    /**
     * What a line may start with before the word that declares something.
     */
    private const string WORDS = '(?:(?:final|abstract|public|protected|private|static|readonly|async|export|default)\s+)*';

    /**
     * The first line of a method or function, of a constant and of a class, each with its name.
     */
    private const array PATTERNS = [
        '/^\s*'.self::WORDS.'function\s+&?(?<name>\w+)\s*\(/' => '%s()',
        '/^\s*'.self::WORDS.'const\s+(?:[\w\\\\|?&]+\s+)?(?<name>\w+)\s*=/' => '%s',
        '/^\s*'.self::WORDS.'(?:class|interface|trait|enum)\s+(?<name>\w+)/' => '%s',
    ];

    /**
     * What stands above a declaration: nothing, a comment or an attribute.
     */
    private const string ABOVE = '/^\s*(?:$|\/\*|\*|\/\/|#)/';

    /**
     * The name each of the lines goes by; a line that belongs to nothing is left out.
     *
     * @param  string  $text
     * @param  list<int>  $lines  counted from one
     * @return array<int, string>
     */
    public function namesAt(string $text, array $lines): array
    {
        $written = explode("\n", $text);
        $names = [];

        foreach (array_unique($lines) as $line) {
            foreach ($this->nameAt($written, $line - 1) as $name) {
                $names[$line] = $name;
            }
        }

        return $names;
    }

    /**
     * What the line at the index belongs to.
     *
     * @param  list<string>  $written
     * @param  int  $at
     * @return Option<string>
     */
    private function nameAt(array $written, int $at): Option
    {
        $below = $at;

        while (preg_match(self::ABOVE, $written[$below] ?? '-') === 1) {
            $below++;
        }

        foreach (array_reverse(array_slice($written, 0, $below + 1)) as $line) {
            $name = self::declaredIn($line);

            if ($name->isDefined()) {
                return $name;
            }
        }

        return new None();
    }

    /**
     * The name the line declares; none when it declares nothing.
     *
     * @param  string  $line
     * @return Option<string>
     */
    private static function declaredIn(string $line): Option
    {
        foreach (self::PATTERNS as $pattern => $shape) {
            if (preg_match($pattern, $line, $found) === 1) {
                return new Some(sprintf($shape, $found['name']));
            }
        }

        return new None();
    }
}
