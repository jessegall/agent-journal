<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Attributes\RawData;
use App\Engine\Docker\Contracts\DockerService;
use Domain\Projects\Dto\ComposeImages;
use Illuminate\Support\Str;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Tag\TaggedValue;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads which images the compose files in a project's folders name, through the Docker of agents, with no program.
 */
#[RawData('a compose file the project wrote')]
final readonly class ComposeImageReader
{
    /**
     * The names Compose looks for, and those of the files it lays over them.
     */
    private const array FILES = [
        'compose.yaml',
        'compose.yml',
        'docker-compose.yaml',
        'docker-compose.yml',
        'compose.override.yaml',
        'compose.override.yml',
        'docker-compose.override.yaml',
        'docker-compose.override.yml',
    ];

    public function __construct(private DockerService $docker) {}

    /**
     * The images the compose files at the top of the folders name, as the container sees them.
     *
     * @param  string  $containerId
     * @param  list<string>  $folders
     * @return ComposeImages
     */
    public function namedIn(string $containerId, array $folders): ComposeImages
    {
        $patterns = [];

        foreach ($folders as $folder) {
            foreach (self::FILES as $file) {
                foreach ($this->docker->fileOf($containerId, "{$folder}/{$file}") as $text) {
                    $patterns = [...$patterns, ...$this->patternsOf($text)];
                }
            }
        }

        return new ComposeImages(array_values(array_unique($patterns)));
    }

    /**
     * The images one file names; every image, when the file cannot be read as YAML.
     *
     * @param  string  $text
     * @return list<string>
     */
    private function patternsOf(string $text): array
    {
        try {
            $file = Yaml::parse($text, Yaml::PARSE_CUSTOM_TAGS);
        } catch (ParseException) {
            return ['*'];
        }

        if (! is_array($file) || ! isset($file['services']) || ! is_array($file['services'])) {
            return [];
        }

        $patterns = [];

        foreach ($file['services'] as $service) {
            if (! is_array($service) || ! isset($service['image'])) {
                continue;
            }

            $image = $service['image'];

            if ($image instanceof TaggedValue) {
                $image = $image->getValue();
            }

            if (is_string($image)) {
                $patterns[] = $this->patternOf($image);
            }
        }

        return $patterns;
    }

    /**
     * The name as Docker lists it, with a * for each variable and the tag or digest Docker takes when none is written.
     */
    private function patternOf(string $image): string
    {
        $name = ComposeImages::shortNameOf(preg_replace('/\$\{.*\}|\$\w+/', '*', $image));

        if (str_contains($name, '*')) {
            return $name;
        }

        if (str_contains($name, '@')) {
            $repository = Str::before($name, '@');

            if (str_contains(Str::afterLast($repository, '/'), ':')) {
                $repository = Str::beforeLast($repository, ':');
            }

            return $repository.'@'.Str::after($name, '@');
        }

        if (str_contains(Str::afterLast($name, '/'), ':')) {
            return $name;
        }

        return "{$name}:latest";
    }
}
