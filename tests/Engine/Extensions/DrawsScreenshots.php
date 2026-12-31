<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

/**
 * The first bytes of pictures of a size, which is all the checks read.
 */
trait DrawsScreenshots
{
    private function png(int $width, int $height): string
    {
        return "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NN', $width, $height)."\x08\x02\x00\x00\x00";
    }

    private function webp(int $width, int $height): string
    {
        $size = substr(pack('V', $width - 1), 0, 3).substr(pack('V', $height - 1), 0, 3);

        return 'RIFF'.pack('V', 22).'WEBPVP8X'.pack('V', 10)."\x00\x00\x00\x00".$size;
    }
}
