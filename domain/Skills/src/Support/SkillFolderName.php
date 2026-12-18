<?php

declare(strict_types=1);

namespace Domain\Skills\Support;

use App\Engine\Options\Option;

/**
 * The folder name a program finds a skill under: its name in lower case, with a hyphen for each run of other characters,
 * at most as long as the programs allow.
 */
final readonly class SkillFolderName
{
    /**
     * The maximum length.
     */
    private const int MAXIMUM_LENGTH = 64;

    /**
     * The fallback.
     */
    private const string FALLBACK = 'skill';

    /**
     * The folder name of a skill of that name; skill when the name holds no letter or digit.
     */
    public static function of(string $name): string
    {
        $lower = strtolower($name);
        $hyphened = (string) preg_replace('/[^a-z0-9]+/', '-', $lower);
        $trimmed = trim($hyphened, '-');
        $cut = substr($trimmed, 0, self::MAXIMUM_LENGTH);
        $shortened = rtrim($cut, '-');

        if (Option::fromValue($shortened)->isEmpty()) {
            return self::FALLBACK;
        }

        return $shortened;
    }
}
