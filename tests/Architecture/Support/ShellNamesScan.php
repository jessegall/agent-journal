<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Override;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The names a shell script declares, read from its text: a function names an action, a variable a value.
 *
 * @implements FileScan<DeclaredName>
 */
final readonly class ShellNamesScan implements FileScan
{
    public function __construct(private string $root) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        $version = sha1_file(__DIR__.'/ShellScript.php').sha1_file(__FILE__).sha1_file(__DIR__.'/DeclaredName.php');

        return 'shell-names-'.sha1($version);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, $this->root);
        $script = ShellScript::inCode($path, $file->code);

        if ($script === null) {
            return [];
        }

        return array_map(fn (string $name) => $this->declaredName($name, $script->path), $script->names());
    }

    /**
     * One name from a line "type<TAB>name" of the script, placed at the script's path; a function names an action.
     */
    private function declaredName(string $line, string $location): DeclaredName
    {
        [$declarationType, $name] = explode("\t", $line) + [
            1 => '',
        ];

        $role = $declarationType === 'function' ? 'action' : 'thing';

        return new DeclaredName($declarationType, $name, $location, $role);
    }
}
