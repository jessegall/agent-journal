<?php

declare(strict_types=1);
use PhpParser\Node;

/**
 * Checks that every Eloquent model makes its new rows through one static create (or createFor...): it prints
 * "file:line<TAB>Model::method" for a public static that saves one new row under another name. A find-or-create, a
 * method writing several rows or changing a locked one is no constructor and keeps its name.
 *
 *   php tools/refactoring/model-constructors.php app domain
 */

require_once dirname(__DIR__, 2).'/vendor/autoload.php';
require_once __DIR__.'/models.php';
require_once __DIR__.'/php-parse.php';

/**
 * The public statics of the models one file declares that save one new row under a name other than create, as
 * "line<TAB>Model::method".
 *
 * @param  list<Node>  $tree
 * @return list<string>
 */
function modelConstructorFaultsIn(string $file, string $code, array $tree): array
{
    $faults = [];

    foreach (modelsIn($tree) as $class) {
        foreach ($class->getMethods() as $method) {
            $body = substr($code, $method->getStartFilePos(), $method->getEndFilePos() - $method->getStartFilePos() + 1);
            $makesRecord = preg_match(ROW_SAVES_NEW, $body) === 1 && preg_match(ROW_NOT_ONE_NEW, $body) === 0;
            $isNamedCreate = str_starts_with($method->name->toString(), 'create');

            if ($method->isStatic() && $method->isPublic() && $makesRecord && ! $isNamedCreate) {
                $faults[] = "{$method->getStartLine()}\t{$class->name}::{$method->name}";
            }
        }
    }

    return $faults;
}

/**
 * @param  list<string>  $arguments
 */
function runModelConstructors(array $arguments): int
{
    $faultCount = 0;

    foreach (array_slice($arguments, 1) as $path) {
        foreach (phpFiles($path) as $file) {
            $code = (string) file_get_contents($file);

            foreach (modelConstructorFaultsIn($file, $code, parsedOnce($file, $code)) as $fault) {
                $faultCount++;
                echo "{$file}:{$fault}\n";
            }
        }
    }

    if ($faultCount > 0) {
        return 1;
    }

    return 0;
}

// Run as a command, not when another tool loads these functions.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(runModelConstructors($argv));
}
