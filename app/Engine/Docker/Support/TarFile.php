<?php

declare(strict_types=1);

namespace App\Engine\Docker\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Reads the text of a file out of the tar archive Docker answers for it.
 */
final readonly class TarFile
{
    private const int BLOCK = 512;

    private const int SIZE_AT = 124;

    private const int SIZE_BYTES = 12;

    private const int TYPE_AT = 156;

    /**
     * The text of the first ordinary file in the archive; none when it holds none.
     *
     * @param  string  $archive
     * @return Option<string>
     */
    public static function textOf(string $archive): Option
    {
        $at = 0;

        while ($at + self::BLOCK <= strlen($archive)) {
            $size = (int) octdec(trim(substr($archive, $at + self::SIZE_AT, self::SIZE_BYTES), " \0"));
            $type = $archive[$at + self::TYPE_AT];

            if ($type === '0' || $type === "\0" && $archive[$at] !== "\0") {
                return new Some(substr($archive, $at + self::BLOCK, $size));
            }

            $at += self::BLOCK + (int) ceil($size / self::BLOCK) * self::BLOCK;
        }

        return None::create();
    }
}
