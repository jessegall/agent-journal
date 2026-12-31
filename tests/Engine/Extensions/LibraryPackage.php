<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

/**
 * The files of a small extension of two domains, with what a test changes of it.
 */
final class LibraryPackage
{
    /**
     * @param  array<string, string>  $files  files to add or to put in place of the usual ones
     * @param  list<string>  $listed  the names of the domains the extension class lists
     * @param  array<string, list<string>>  $needs  the domains of the extension each one requires
     * @return array<string, string>
     */
    public static function files(array $files = [], array $listed = ['Shelves', 'Loans'], array $needs = []): array
    {
        $classes = implode(', ', array_map(
            static fn (string $name): string => "\\Library\\{$name}\\{$name}Domain::class",
            $listed,
        ));

        $own = [
            'composer.json' => (string) json_encode(['name' => 'acme/library', 'require' => ['php' => '^8.6']]),
            'src/LibraryExtension.php' => "<?php\n\nnamespace Library;\n\nfinal class LibraryExtension\n{\n"
                ."    public function title(): string\n    {\n        return __('library_shelves.extension');\n    }\n\n"
                ."    public function domains(): array\n    {\n        return [{$classes}];\n    }\n}\n",
        ];

        foreach (['Shelves', 'Loans'] as $name) {
            $required = implode(', ', array_map(
                static fn (string $needed): string => "\\Library\\{$needed}\\{$needed}Domain::class",
                $needs[$name] ?? [],
            ));

            $own["domain/{$name}/src/{$name}Domain.php"] = "<?php\n\nnamespace Library\\{$name};\n\n"
                ."use App\\Engine\\Domains\\DependencyDeclaration;\n\nfinal class {$name}Domain\n{\n"
                ."    public function title(): string\n    {\n        return '{$name}';\n    }\n\n"
                ."    public function dependencies(): DependencyDeclaration\n    {\n"
                ."        return new DependencyDeclaration(required: [{$required}]);\n    }\n}\n";
        }

        $own['domain/Shelves/lang/en/library_shelves.php'] = "<?php\n\nreturn ['extension' => 'Library'];\n";

        return [...$own, ...$files];
    }
}
