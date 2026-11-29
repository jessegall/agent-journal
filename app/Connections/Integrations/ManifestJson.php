<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Attributes\Rules\DecodesAnyJson;
use App\Connections\Exceptions\IntegrationRefused;
use JsonException;

/**
 * Decodes an integration manifest strictly: the JSON must be one object, and no object in it may name a member twice,
 * which PHP's own decoder would accept by keeping the last.
 */
final class ManifestJson
{
    private int $at = 0;

    private function __construct(private readonly string $module, private readonly string $json) {}

    /**
     * @return array<array-key, mixed>
     */
    #[DecodesAnyJson]
    public static function decode(string $module, string $json): array
    {
        try {
            $decoded = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $refused) {
            throw IntegrationRefused::unreadable($module, $refused->getMessage(), $refused);
        }

        if (! is_array($decoded) || (array_is_list($decoded) && $decoded !== [])) {
            throw IntegrationRefused::unreadable($module, 'its manifest is not one JSON object');
        }

        new self($module, $json)->value('');

        return $decoded;
    }

    // The JSON is already known to be valid, so this walk only follows its structure and compares member names.
    private function value(string $path): void
    {
        $this->skipSpace();

        match ($this->json[$this->at]) {
            '{' => $this->object($path),
            '[' => $this->list($path),
            '"' => $this->string(),
            default => $this->scalar(),
        };
    }

    private function object(string $path): void
    {
        $this->at++;
        $names = [];

        while (true) {
            $this->skipSpace();

            if ($this->json[$this->at] === '}') {
                $this->at++;

                return;
            }

            $name = $this->string();

            if (isset($names[$name])) {
                throw IntegrationRefused::duplicateMember($this->module, "{$path}/{$name}");
            }

            $names[$name] = true;
            $this->skipSpace();
            $this->at++;
            $this->value("{$path}/{$name}");
            $this->skipSpace();

            if ($this->json[$this->at] === ',') {
                $this->at++;
            }
        }
    }

    private function list(string $path): void
    {
        $this->at++;
        $index = 0;

        while (true) {
            $this->skipSpace();

            if ($this->json[$this->at] === ']') {
                $this->at++;

                return;
            }

            $this->value("{$path}/{$index}");
            $index++;
            $this->skipSpace();

            if ($this->json[$this->at] === ',') {
                $this->at++;
            }
        }
    }

    #[DecodesAnyJson]
    private function string(): string
    {
        if (preg_match('/"(?:[^"\\\\]|\\\\.)*"/A', $this->json, $match, 0, $this->at) !== 1) {
            throw IntegrationRefused::unreadable($this->module, 'its manifest holds a text that does not end');
        }

        $this->at += strlen($match[0]);

        return (string) json_decode($match[0]);
    }

    private function scalar(): void
    {
        if (preg_match('/[^,\]}\s]+/A', $this->json, $match, 0, $this->at) !== 1) {
            throw IntegrationRefused::unreadable($this->module, 'its manifest holds an empty value');
        }

        $this->at += strlen($match[0]);
    }

    private function skipSpace(): void
    {
        $this->at += strspn($this->json, " \t\r\n", $this->at);
    }
}
