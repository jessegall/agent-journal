<?php

declare(strict_types=1);

namespace App\Shell;

use App\Processes\Dtos\Word;
use App\Shell\Attributes\OutsideTheRootFolder;
use App\Shell\Data\ScriptBinding;
use App\Shell\Dtos\Images\PackageFile;
use App\Shell\Dtos\ScriptBody;
use App\Support\Files\Enums\RootFolderExemption;
use JsonException;
use PhpOption\Option;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;

/**
 * Finds the package script a composer, npm or pnpm command runs in the trusted
 * project root's composer.json or package.json, with the digest of its body. A script name is never a class by
 * itself: the classifier reads the body line by line.
 */
final readonly class PackageScriptFinder
{
    private const array PACKAGE_FILES = [
        'composer' => 'composer.json',
        'npm' => 'package.json',
        'pnpm' => 'package.json',
    ];

    /**
     * Composer callbacks that only adjust Composer itself and run nothing.
     */
    private const array HARMLESS_CALLBACKS = ['Composer\\Config::disableProcessTimeout'];

    /**
     * The script the words run, or none when they run no script of the project.
     *
     * @param  list<Word>  $words  the command's words, the program first
     * @return list<ScriptBody>
     */
    public function scriptOf(string $tool, array $words, string $workingFolder, string $projectRoot): array
    {
        if (! $this->hasPackageFile($tool)) {
            return [];
        }

        $name = $this->scriptName($tool, $words);

        if (! $this->hasName($name)) {
            return [];
        }

        $folder = $this->packageFolderOf($tool, $workingFolder, $projectRoot);

        return $this->bodyOf($tool, $name, $folder);
    }

    /**
     * The nearest folder from the working folder up to the project root that holds the manager's package file, as
     * the manager itself finds it; the project root when none on the way does.
     */
    private function packageFolderOf(string $tool, string $workingFolder, string $projectRoot): string
    {
        $root = rtrim($projectRoot, '/');
        $folder = rtrim($workingFolder, '/');

        while ($folder !== $root && str_starts_with($folder, "{$root}/")) {
            if ($this->hasPackageManifest($folder, $tool)) {
                return $folder;
            }

            $folder = dirname($folder);
        }

        return $root;
    }

    /**
     * @return list<ScriptBody>
     */
    #[OutsideTheRootFolder(RootFolderExemption::CommandFileSystem)]
    public function bodyOf(string $tool, string $name, string $projectRoot): array
    {
        $file = self::PACKAGE_FILES[$tool];
        $path = rtrim($projectRoot, '/')."/{$file}";
        $lines = $this->lines($path, $name);

        if (! $this->hasLines($lines)) {
            return [];
        }

        $binding = ScriptBinding::from([
            'package_file' => $file,
            'script' => $name,
            'digest' => hash('sha256', json_encode($lines, JSON_THROW_ON_ERROR)),
        ]);

        return [
            new ScriptBody(
                $binding,
                $lines,
            ),
        ];
    }

    public function isHarmlessCallback(string $line): bool
    {
        return in_array($line, self::HARMLESS_CALLBACKS, true);
    }

    /**
     * The package file its text reads as, with no scripts when it is not a JSON object of that shape.
     */
    private static function packageOf(string $text): PackageFile
    {
        try {
            return PackageFile::from(json_decode($text, true, 512, JSON_THROW_ON_ERROR));
        } catch (JsonException|CannotCreateData|TypeError $invalidPackage) {
            return new PackageFile();
        }
    }

    /**
     * @return list<string>
     */
    #[OutsideTheRootFolder(RootFolderExemption::CommandFileSystem)]
    private function lines(string $path, string $name): array
    {
        if (! $this->hasScriptFile($path)) {
            return [];
        }

        return self::packageOf((string) file_get_contents($path))->linesOf($name);
    }

    /** @param list<Word> $words */
    private function scriptName(string $tool, array $words): string
    {
        $operands = array_slice($words, 1, 2);
        $texts = array_map(fn (Word $word) => (string) $word->literal(), $operands);
        $first = Option::fromArraysValue($texts, 0)->getOrElse('');

        return match (true) {
            in_array($first, ['run', 'run-script'], true) => Option::fromArraysValue($texts, 1)->getOrElse(''),
            $first === 'test' && $tool !== 'composer' => 'test',
            $tool === 'composer' => $first,
            default => '',
        };
    }

    /** @phpstan-assert-if-true !'' $name */
    private function hasName(string $name): bool
    {
        return $name !== '';
    }

    /**
     * @param  array<array-key, mixed>  $lines
     *
     * @phpstan-assert-if-true !array{} $lines
     */
    private function hasLines(array $lines): bool
    {
        return $lines !== [];
    }

    private function hasPackageFile(string $tool): bool
    {
        return isset(self::PACKAGE_FILES[$tool]);
    }

    private function hasPackageManifest(string $folder, string $tool): bool
    {
        return $this->hasScriptFile($folder.'/'.self::PACKAGE_FILES[$tool]);
    }

    #[OutsideTheRootFolder(RootFolderExemption::CommandFileSystem)]
    private function hasScriptFile(string $path): bool
    {
        return is_file($path);
    }
}
