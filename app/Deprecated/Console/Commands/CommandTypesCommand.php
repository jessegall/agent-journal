<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Support\CommandRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Engine\Reflection\Reflector;
use Generator;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * Writes each command's result type from its handler: the type in its @extends <Base>Command<TResult> tag becomes what
 * the handler's handle() gives, unwrapped from an Option or a generator's return, with the imports it needs.
 *
 * @deprecated
 */
final class CommandTypesCommand extends Command
{
    private const array SCALARS = [
        'string',
        'int',
        'float',
        'bool',
        'array',
        'null',
        'true',
        'false',
        'mixed',
    ];

    protected $signature = 'commands:types {--check : List the commands whose declared result differs, writing nothing}';

    protected $description = 'Write every command\'s result type from what its handler gives';

    public function handle(CommandRegistry $registry, FileService $files): int
    {
        $differing = $this->differingCommands($registry, $files);

        $this->showDifferingCommands($differing);

        if ($this->hasOutdatedCommandTypes($differing)) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Whether the command's declared result differed from its handler's, writing it unless only checking.
     *
     * @param  class-string  $command
     * @param  class-string  $handler
     */
    private function writeResultOf(FileService $files, string $command, string $handler, bool $isValidationOnly): bool
    {
        $file = self::projectFileOf($command);
        $source = $files->read($file);
        $types = array_map(self::leavingTypeOf(...), $this->resultTypesOf($files, $handler));

        $hasResultTypes = $types !== [];

        if (! $hasResultTypes) {
            return false;
        }

        $hasTypeDeclaration = preg_match('/(@extends\s+\w*Command<)(.+)(>)/', $source, $tag) === 1;

        if (! $hasTypeDeclaration) {
            return false;
        }

        $written = implode('|', array_map(self::shortName(...), $types));

        if ($this->hasCurrentTypeDeclaration($written, $tag)) {
            return false;
        }

        if (! $isValidationOnly) {
            $updated = str_replace($tag[0], $tag[1].$written.$tag[3], $source);
            $namespace = Reflector::of($command)->namespaceName();
            $files->write($file, self::withImports($updated, $types, $namespace));
        }

        return true;
    }

    /**
     * The type a handler's answer leaves the bus as: a record leaves as its identity.
     */
    private static function leavingTypeOf(string $type): string
    {
        if (Reflector::extendsType($type, Model::class)) {
            return RecordIdentity::class;
        }

        return $type;
    }

    /**
     * The full names of what the handler's handle() gives; none when its doc names a type this command cannot follow.
     *
     * @param  class-string  $handler
     * @return list<string>
     */
    private function resultTypesOf(FileService $files, string $handler): array
    {
        $handle = Reflector::of($handler)->method('handle');
        $declared = $handle->returnType();

        if ($declared->isEmpty()) {
            return [];
        }

        $name = $declared->get()->isNamed() ? $declared->get()->name() : '';

        return match ($name) {
            'void' => ['null'],
            Generator::class => $this->commentTypesOf($files, $handler, '/@return\s+Generator<[^,]+,[^,]+,[^,]+,\s*(.+)>\s*$/m'),
            Option::class => $this->commentTypesOf($files, $handler, '/@return\s+Option<(.+)>\s*$/m'),
            '' => [],
            default => [$name],
        };
    }

    /**
     * The types the handler's handle() doc names in the pattern's group, an Option's inner type unwrapped, each as a
     * full name; none for a generic type this command does not rewrite.
     *
     * @param  class-string  $handler
     * @return list<string>
     */
    private function commentTypesOf(FileService $files, string $handler, string $pattern): array
    {
        $declaration = Reflector::of($handler);
        $comment = $declaration->method('handle')->documentationComment();

        if ($comment->isEmpty()) {
            return [];
        }

        $hasTypeAnnotation = preg_match($pattern, $comment->get(), $match) === 1;

        if (! $hasTypeAnnotation) {
            return [];
        }

        $text = (string) preg_replace('/^Option<(.+)>$/', '$1', trim($match[1]));

        if ($this->hasGenericArguments($text)) {
            return [];
        }

        $imports = self::importsOf($files->read(self::projectFileOf($handler)));
        $namespace = $declaration->namespaceName();

        return array_map(fn (string $type) => self::fullName(trim($type), $imports, $namespace), explode('|', $text));
    }

    /**
     * @param  array<string, string>  $imports
     */
    private static function fullName(string $type, array $imports, string $namespace): string
    {
        if (self::isVoidType($type)) {
            return 'null';
        }

        if (self::isScalarType($type)) {
            return strtolower($type);
        }

        return $imports[$type] ?? $namespace.'\\'.$type;
    }

    private static function shortName(string $type): string
    {
        return class_basename($type);
    }

    /**
     * The source with a use line for every class of the types it does not hold yet, outside its own namespace.
     *
     * @param  list<string>  $types
     */
    private static function withImports(string $source, array $types, string $namespace): string
    {
        foreach ($types as $type) {
            $isClass = str_contains($type, '\\') && Reflector::exists($type);
            $isImported = str_contains($source, "use {$type};");
            $isLocal = $isClass && Reflector::of($type)->namespaceName() === $namespace;

            $needsImport = $isClass && ! $isImported && ! $isLocal;

            if ($needsImport) {
                $source = (string) preg_replace('/(namespace [^;]+;\n\n)/', "$1use {$type};\n", $source, 1);
            }
        }

        return $source;
    }

    /**
     * @return array<string, string>
     */
    private static function importsOf(string $source): array
    {
        preg_match_all('/^use\s+([\w\\\\]+)(?:\s+as\s+(\w+))?;/m', $source, $found, PREG_SET_ORDER);

        $imports = [];

        foreach ($found as $import) {
            $imports[$import[2] ?? class_basename($import[1])] = $import[1];
        }

        return $imports;
    }

    /**
     * The project file that declares the class.
     *
     * @param  class-string  $class
     */
    private static function projectFileOf(string $class): FilePath
    {
        $absolute = Reflector::of($class)->fileName()->get();
        $relative = ltrim(substr($absolute, strlen(base_path())), '/');

        return FilePath::in(RootFolder::Project, $relative);
    }

    /** @return list<string> */
    private function differingCommands(CommandRegistry $registry, FileService $files): array
    {
        $differing = [];

        foreach ($registry->handlerMap() as $command => $handler) {
            $declaration = Reflector::find($handler);

            if ($declaration->isEmpty()) {
                continue;
            }

            $isWritten = $this->writeResultOf(
                $files,
                $command,
                $declaration->get()->name(),
                (bool) $this->option('check'),
            );

            if ($isWritten) {
                $differing[] = $command;
            }
        }

        return $differing;
    }

    /** @param list<string> $differing */
    private function showDifferingCommands(array $differing): void
    {
        foreach ($differing as $command) {
            $this->line($command);
        }

        $this->info(count($differing).' command result types differ from their handlers.');
    }

    private function hasGenericArguments(string $text): bool
    {
        return str_contains($text, '<');
    }

    private static function isScalarType(string $type): bool
    {
        return in_array(strtolower($type), self::SCALARS, true);
    }

    /**
     * @param  array<array-key, mixed>  $differing
     *
     * @phpstan-assert-if-true !=array{} $differing
     */
    private function hasOutdatedCommandTypes(array $differing): bool
    {
        return $this->option('check') && $differing !== [];
    }

    /** @param  array<array-key, mixed>  $tag */
    private function hasCurrentTypeDeclaration(string $written, array $tag): bool
    {
        return $written === $tag[2];
    }

    private static function isVoidType(string $type): bool
    {
        return strtolower($type) === 'void';
    }
}
