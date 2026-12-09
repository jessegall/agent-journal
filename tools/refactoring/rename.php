<?php

declare(strict_types=1);

/**
 * The one rename tool: renames every name holding a word or phrase of the map to hold its replacement, in PHP,
 * TypeScript and Vue, from each file's syntax tree, all in one run. Give every rename of a piece of work in one map.
 *
 *   php tools/refactoring/rename.php --map=answered:carried,answerMessage:recordMessage [--type=class,method]
 *       [--namespace=App\\Sessions] [--path=app] [--verb]
 *   php tools/refactoring/rename.php ... --apply
 *
 * Without --apply it prints every rename it would make. --verb renames only actions that start with the word.
 */

require_once __DIR__.'/project-names.php';
require_once __DIR__.'/name-renames.php';

chdir(dirname(__DIR__, 2));
ini_set('memory_limit', '512M');

exit(renameNames(array_slice($argv, 1)));
