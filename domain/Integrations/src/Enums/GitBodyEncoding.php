<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

/**
 * How a clone's request body is encoded, read from its Content-Encoding: Git gzips an upload-pack request past 1 KB.
 *
 * @deprecated
 */
enum GitBodyEncoding: string
{
    case Plain = '';
    case Gzip = 'gzip';

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return match ($this) {
            self::Plain => [],
            self::Gzip => ['Content-Encoding' => $this->value],
        };
    }
}
