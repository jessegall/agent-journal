<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use Domain\Plugins\Exceptions\PluginRefused;

/**
 * The container image a plugin brings to check with, pinned by its digest, and the command that runs in it.
 */
final readonly class CheckImage
{
    /**
     * The shape of an image with its exact digest. A tag alone is refused, as what stands behind it can change.
     */
    private const string IMAGE_PATTERN = '#^[a-z0-9][a-z0-9._:/-]{0,199}@sha256:[a-f0-9]{64}$#D';

    private const int WORDS_LIMIT = 40;

    private const string WORD_PATTERN = '#^.{1,500}$#Dsu';

    /**
     * @param  string  $image  with its digest
     * @param  non-empty-list<string>  $command
     */
    private function __construct(public string $image, public array $command) {}

    /**
     * The image as the manifest declares it; refused for an image without a digest and a command of another shape.
     */
    public static function declared(mixed $image, mixed $command): self
    {
        $isImage = is_string($image) && preg_match(self::IMAGE_PATTERN, $image) === 1;

        $isCommand = is_array($command) && array_is_list($command) && $command !== []
            && count($command) <= self::WORDS_LIMIT && array_all($command, self::isWord(...));

        if (! $isImage || ! $isCommand) {
            throw PluginRefused::invalidImage();
        }

        return new self($image, $command);
    }

    /**
     * The same image with another command of the plugin.
     *
     * @param  non-empty-list<string>  $command
     * @return self
     */
    public function withCommand(array $command): self
    {
        return new self($this->image, $command);
    }

    /**
     * The command with the folder of the project and the other places filled in.
     *
     * @param  string  $projectFolder
     * @param  array<string, string>  $places  what stands for each further placeholder
     * @return non-empty-list<string>
     */
    public function commandFor(string $projectFolder, array $places = []): array
    {
        $filled = [
            PluginToolDescription::PROJECT => $projectFolder,
            ...$places,
        ];

        $words = array_values(array_filter(
            array_slice($this->command, 1),
            static fn (string $word): bool => isset($filled[PluginToolDescription::CHANGES])
                || ! str_contains($word, PluginToolDescription::CHANGES),
        ));

        return array_map(static fn (string $word): string => strtr($word, $filled), [$this->command[0], ...$words]);
    }

    /**
     * Whether its command names the placeholder.
     */
    public function takes(string $placeholder): bool
    {
        return str_contains(implode(' ', $this->command), $placeholder);
    }

    /**
     * Whether the value is one word of a command.
     */
    private static function isWord(mixed $word): bool
    {
        return is_string($word) && preg_match(self::WORD_PATTERN, $word) === 1;
    }
}
