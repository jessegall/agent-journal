<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos\Images;

use JsonException;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;

/**
 * A composer.json or package.json, the scripts it names: each a line or a list of lines.
 *
 * @deprecated
 */
final class PackageFile extends Dto
{
    /**
     * @param  array<string, string|list<string>>  $scripts
     */
    public function __construct(public readonly array $scripts = []) {}

    /**
     * The lines the named script runs, none when the file names no such script.
     *
     * @return list<string>
     */
    public function linesOf(string $name): array
    {
        if (! $this->hasScript($name)) {
            return [];
        }

        return array_map(strval(...), (array) $this->scripts[$name]);
    }

    private function hasScript(string $name): bool
    {
        return array_key_exists($name, $this->scripts);
    }

    /**
     * The package file its text reads as, with no scripts when it is not a JSON object of that shape.
     */
    public static function packageOf(string $text): self
    {
        try {
            return self::from(json_decode($text, true, 512, JSON_THROW_ON_ERROR));
        } catch (JsonException|CannotCreateData|TypeError $invalidPackage) {
            return new self();
        }
    }
}
