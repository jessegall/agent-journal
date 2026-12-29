<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

/**
 * The files of a small extension that fits, with what a test changes of it.
 */
final class SmallPackage
{
    /**
     * @param  string  $package
     * @param  array<string, string>  $files  files to add or to put in place of the usual ones
     * @param  array<string, mixed>  $composer  entries of composer.json to add or to replace
     * @return array<string, string>
     */
    public static function files(string $package = 'acme/box-labels', array $files = [], array $composer = []): array
    {
        $entries = [
            'name' => $package,
            'description' => 'Prints labels.',
            'require' => ['php' => '^8.6'],
            ...$composer,
        ];

        return [
            'composer.json' => (string) json_encode($entries),
            'src/BoxLabelsDomain.php' => "<?php\n\nnamespace Domain\\BoxLabels;\n\nfinal class BoxLabelsDomain {}\n",
            ...$files,
        ];
    }
}
