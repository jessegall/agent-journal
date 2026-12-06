<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\CommandRegistry;
use App\Support\Reflection\Reflector;
use Generator;
use Illuminate\Console\Command;
use PhpOption\Option;

/**
 * Writes each command's result type from its handler: the type in its @extends <Base>Command<TResult> tag becomes what
 * the handler's handle() gives, unwrapped from an Option or a generator's return, with the imports it needs.
 */
final class CommandTypesCommand extends Command
{
    private const array SCALARS = ['string', 'int', 'float', 'bool', 'array', 'null', 'true', 'false', 'mixed'];

    protected $signature = 'commands:types {--check : List the commands whose declared result differs, writing nothing}';

    protected $description = 'Write every command\'s result type from what its handler gives';

    public function handle(CommandRegistry $registry): int
    {
        $differing = [];

        foreach ($registry->handlerMap() as $command => $handler) {
            $isWritten = $this->writeResultOf($command, $handler, (bool) $this->option('check'));

            if ($isWritten) {
                $differing[] = $command;
            }
        }

        foreach ($differing as $command) {
            $this->line($command);
        }

        $this->info(count($differing).' command result types differ from their handlers.');

        return $this->option('check') && $differing !== [] ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Whether the command's declared result differed from its handler's, writing it unless only checking.
     *
     * @param  class-string  $command
     * @param  class-string  $handler
     */
    private function writeResultOf(string $command, string $handler, bool $isCheckOnly): bool
    {
        $file = Reflector::of($command)->fileName()->getOrElse('');
        $source = (string) file_get_contents($file);
        $types = $this->resultTypesOf($handler);

        if ($types === [] || preg_match('/(@extends\s+\w*Command<)(.+)(>)/', $source, $tag) !== 1) {
            return false;
        }

        $written = implode('|', array_map(self::shortName(...), $types));

        if ($written === $tag[2]) {
            return false;
        }

        if (! $isCheckOnly) {
            $updated = str_replace($tag[0], $tag[1].$written.$tag[3], $source);
            file_put_contents($file, self::withImports($updated, $types, Reflector::of($command)->namespaceName()));
        }

        return true;
    }

    /**
     * The full names of what the handler's handle() gives; none when its doc names a type this command cannot follow.
     *
     * @param  class-string  $handler
     * @return list<string>
     */
    private function resultTypesOf(string $handler): array
    {
        $handle = Reflector::of($handler)->method('handle');
        $declared = $handle->returnType();

        if ($declared->isEmpty()) {
            return [];
        }

        $name = $declared->get()->isNamed() ? $declared->get()->name() : '';

        return match ($name) {
            'void' => ['null'],
            Generator::class => $this->commentTypesOf($handler, '/@return\s+Generator<[^,]+,[^,]+,[^,]+,\s*(.+)>\s*$/m'),
            Option::class => $this->commentTypesOf($handler, '/@return\s+Option<(.+)>\s*$/m'),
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
    private function commentTypesOf(string $handler, string $pattern): array
    {
        $comment = Reflector::of($handler)->method('handle')->documentationComment()->getOrElse('');

        if (preg_match($pattern, $comment, $match) !== 1) {
            return [];
        }

        $text = preg_replace('/^Option<(.+)>$/', '$1', trim($match[1])) ?? '';

        if (str_contains($text, '<')) {
            return [];
        }

        $imports = self::importsOf(Reflector::of($handler)->fileName()->getOrElse(''));
        $namespace = Reflector::of($handler)->namespaceName();

        return array_map(fn (string $type) => self::fullName(trim($type), $imports, $namespace), explode('|', $text));
    }

    /**
     * @param  array<string, string>  $imports
     */
    private static function fullName(string $type, array $imports, string $namespace): string
    {
        if (strtolower($type) === 'void') {
            return 'null';
        }

        if (in_array(strtolower($type), self::SCALARS, true)) {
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

            if ($isClass && ! $isImported && ! $isLocal) {
                $source = (string) preg_replace('/(namespace [^;]+;\n\n)/', "$1use {$type};\n", $source, 1);
            }
        }

        return $source;
    }

    /**
     * @return array<string, string>
     */
    private static function importsOf(string $file): array
    {
        preg_match_all('/^use\s+([\w\\\\]+)(?:\s+as\s+(\w+))?;/m', (string) file_get_contents($file), $found, PREG_SET_ORDER);

        $imports = [];

        foreach ($found as $import) {
            $imports[$import[2] ?? class_basename($import[1])] = $import[1];
        }

        return $imports;
    }
}
