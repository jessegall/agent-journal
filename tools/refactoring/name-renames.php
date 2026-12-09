<?php

declare(strict_types=1);

/**
 * Renames every name holding a word or phrase of the map to hold its replacement, all in one run, narrowed to a type
 * of name, a namespace or a folder, through the syntax tree renamers: move.php, rename-member.php and
 * rename-frontend.cjs; shell names are renamed by hand. Without --apply it only prints the renames.
 */

require_once __DIR__.'/project-names.php';
require_once __DIR__.'/name-word-splitting.php';

/**
 * @param  list<string>  $arguments  --map=old:new,old2:new2 [--type=class,method] [--namespace=App\Pipes] [--path=app] [--verb] [--apply]
 */
function renameNames(array $arguments): int
{
    $options = renameOptions($arguments);
    $files = projectFiles($options['paths']);
    $phpFiles = array_values(array_filter($files, fn (string $file) => str_ends_with($file, '.php')));
    $selected = array_filter(declaredNames($phpFiles), fn (DeclaredName $declared) => isChosen($declared, $options));
    $frontendSelected = array_values(array_filter(
        frontendNames($options['paths']),
        fn (DeclaredName $declared) => in_array(preg_replace('/:\d+$/', '', $declared->location), $files, true) && isChosen($declared, $options),
    ));
    $typeLines = [];
    $memberLines = [];

    foreach ($frontendSelected as $declared) {
        echo 'frontend '.frontendRenameLine($declared, $options)."\n";
    }

    foreach ($selected as $declared) {
        $line = renameLine($declared, $options);
        $declared->owner !== '' && in_array($declared->declarationType, ['class', 'interface', 'trait', 'enum'], true)
            ? $typeLines[] = $line
            : $memberLines[] = $line;
    }

    echo implode("\n", [...$typeLines, ...$memberLines])."\n";

    if (! $options['apply']) {
        return 0;
    }

    return max(
        applyRenames(array_values(array_unique($typeLines)), array_values(array_unique($memberLines))),
        applyFrontendRenames($frontendSelected, $options),
    );
}

/**
 * @param  list<string>  $arguments
 * @return array{pairs: list<array{string, string}>, types: list<string>, namespace: string, paths: list<string>, apply: bool, verb: bool}
 */
function renameOptions(array $arguments): array
{
    $options = [
        'pairs' => [],
        'types' => [],
        'namespace' => '',
        'paths' => [],
        'apply' => false,
        'verb' => false,
    ];

    foreach ($arguments as $argument) {
        match (true) {
            str_starts_with($argument, '--map=') => $options['pairs'] = renamePairsOf(substr($argument, 6)),
            str_starts_with($argument, '--type=') => $options['types'] = explode(',', substr($argument, 7)),
            str_starts_with($argument, '--namespace=') => $options['namespace'] = ltrim(substr($argument, 12), '\\'),
            str_starts_with($argument, '--path=') => $options['paths'][] = substr($argument, 7),
            $argument === '--apply' => $options['apply'] = true,
            $argument === '--verb' => $options['verb'] = true,
            default => null,
        };
    }

    $options['paths'] = $options['paths'] ?: PROJECT_FOLDERS;

    return $options;
}

/**
 * The map's pairs as phrases of lowercase words: answerMessage:recordMessage and "answer message:record message" are
 * the same pair.
 *
 * @return list<array{string, string}>
 */
function renamePairsOf(string $map): array
{
    $pairs = [];

    foreach (explode(',', $map) as $pair) {
        [$old, $new] = explode(':', $pair) + [1 => ''];

        if ($old !== '' && $new !== '') {
            $pairs[] = [
                phraseOf($old),
                phraseOf($new),
            ];
        }
    }

    return $pairs;
}

/**
 * A name or a phrase as its lowercase words parted by single spaces.
 */
function phraseOf(string $text): string
{
    $words = array_merge(...array_map(wordsOf(...), explode(' ', trim($text))));

    return implode(' ', array_map(strtolower(...), $words));
}

/**
 * Whether a name holds a word of the map, or with --verb is an action (a method or function that returns nothing, or an
 * action class) that starts with it, where an action keeps its verb.
 *
 * @param  array{pairs: list<array{string, string}>, types: list<string>, namespace: string, verb: bool}  $options
 */
function isChosen(DeclaredName $declared, array $options): bool
{
    $words = wordsOf($declared->name);
    $isAction = $declared->role === 'action';
    $holdsWord = false;

    foreach ($options['pairs'] as [$word]) {
        $holdsWord = $holdsWord || ($options['verb']
            ? $isAction && ($words[0] ?? '') === $word
            : holdsPhrase($words, explode(' ', $word)));
    }

    $isType = $options['types'] === [] || in_array($declared->declarationType, $options['types'], true);
    $isInNamespace = $options['namespace'] === '' || str_starts_with($declared->owner, $options['namespace'].'\\');

    return $holdsWord && $isType && $isInNamespace;
}

/**
 * The renamer's line for one name: "Owner NewName" for a type, "<kind> <owner or file> old new" for the rest.
 *
 * @param  array{pairs: list<array{string, string}>, verb: bool}  $options
 */
function renameLine(DeclaredName $declared, array $options): string
{
    $shortName = ltrim((string) preg_replace('/^.*::|\(\)$/', '', $declared->name), '$');
    $renamed = replacedWord($shortName, $options);
    $file = (string) preg_replace('/:\d+$/', '', $declared->location);

    return match ($declared->declarationType) {
        'class', 'interface', 'trait', 'enum' => "{$declared->owner} {$renamed}",
        'parameter', 'variable' => "variable {$file} {$shortName} {$renamed}",
        'case' => "constant {$declared->owner} {$shortName} {$renamed}",
        default => "{$declared->declarationType} {$declared->owner} {$shortName} {$renamed}",
    };
}

/**
 * The identifier with every pair of the map applied in order.
 *
 * @param  array{pairs: list<array{string, string}>, verb: bool}  $options
 */
function replacedWord(string $identifier, array $options): string
{
    foreach ($options['pairs'] as [$word, $replacement]) {
        $identifier = replacedPhrase($identifier, $word, $replacement, $options['verb']);
    }

    return $identifier;
}

/**
 * The identifier with each whole run of the phrase replaced, or with a verb only its first, in the spelling of the
 * words it replaces (report, Report or REPORT).
 */
function replacedPhrase(string $identifier, string $word, string $replacement, bool $isVerb): string
{
    preg_match_all('/[A-Z]+(?![a-z])|[A-Z]?[a-z0-9]+|[^A-Za-z0-9]+/', $identifier, $segments);
    $segments = $segments[0];
    $phrase = explode(' ', $word);
    $replacementWords = explode(' ', $replacement);
    $replaced = [];

    for ($at = 0; $at < count($segments); $at++) {
        $run = phraseRunAt($segments, $at, $phrase);

        if ($run === [] || ($isVerb && $at !== 0)) {
            $replaced[] = $segments[$at];

            continue;
        }

        $replaced[] = spelledLike($segments, $run, $replacementWords);
        $at = end($run);
    }

    return implode('', $replaced);
}

/**
 * Whether the words of a name hold the phrase's words one after another.
 *
 * @param  list<string>  $words
 * @param  list<string>  $phrase
 */
function holdsPhrase(array $words, array $phrase): bool
{
    for ($at = 0; $at + count($phrase) <= count($words); $at++) {
        if (array_slice($words, $at, count($phrase)) === $phrase) {
            return true;
        }
    }

    return false;
}

/**
 * The places of the segments that spell the phrase from a segment on, word segments with at most one separator
 * between two of them, or none when the phrase does not start there.
 *
 * @param  list<string>  $segments
 * @param  list<string>  $phrase
 * @return list<int>
 */
function phraseRunAt(array $segments, int $at, array $phrase): array
{
    $run = [];

    foreach ($phrase as $index => $word) {
        if ($index > 0 && preg_match('/^[^A-Za-z0-9]$/', $segments[$at] ?? '') === 1) {
            $at++;
        }

        if (strtolower($segments[$at] ?? '') !== $word) {
            return [];
        }

        $run[] = $at;
        $at++;
    }

    return $run;
}

/**
 * The replacement's words written the way the matched segments were: REPORT_NAME, ReportName, reportName or
 * report_name.
 *
 * @param  list<string>  $segments
 * @param  list<int>  $run
 * @param  list<string>  $replacement
 */
function spelledLike(array $segments, array $run, array $replacement): string
{
    $first = $segments[$run[0]];
    $separator = count($run) > 1 && $run[1] - $run[0] === 2 ? $segments[$run[0] + 1] : '';
    $isUpper = $first === strtoupper($first) && ctype_alpha($first) && strlen($first) > 1;
    $words = [];

    foreach ($replacement as $index => $word) {
        $words[] = match (true) {
            $isUpper => strtoupper($word),
            $separator === '' && ($index > 0 || ctype_upper($first[0])) => ucfirst($word),
            $index === 0 && ctype_upper($first[0]) => ucfirst($word),
            default => $word,
        };
    }

    if ($separator === '' && count($run) === 1 && count($replacement) > 1 && str_contains(implode('', $segments), '_')) {
        $separator = '_';
    }

    return implode($separator, $words);
}

/**
 * Hands the lines to the two renamers, types first so a member rename finds its type at its new name.
 *
 * @param  list<string>  $typeLines
 * @param  list<string>  $memberLines
 */
function applyRenames(array $typeLines, array $memberLines): int
{
    $status = 0;

    foreach ([
        [
            'move.php',
            $typeLines,
        ],
        [
            'rename-member.php',
            $memberLines,
        ],
    ] as [$renamer, $lines]) {
        if ($lines === []) {
            continue;
        }

        $list = (string) tempnam(sys_get_temp_dir(), 'renames');
        file_put_contents($list, implode("\n", $lines)."\n");
        passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__."/{$renamer}").' --list='.escapeshellarg($list), $code);
        unlink($list);
        $status = max($status, $code);
    }

    return $status;
}

/**
 * The frontend renamer's line for one name: "<file>:<line> old new", the name without the component it is in.
 *
 * @param  array{pairs: list<array{string, string}>, verb: bool}  $options
 */
function frontendRenameLine(DeclaredName $declared, array $options): string
{
    $shortName = (string) preg_replace('/^.*::/', '', $declared->name);

    return "{$declared->location} {$shortName} ".replacedWord($shortName, $options);
}

/**
 * Hands every frontend rename to rename-frontend.cjs at once, which renames them on one load of the language service.
 *
 * @param  list<DeclaredName>  $names
 * @param  array{pairs: list<array{string, string}>, verb: bool}  $options
 */
function applyFrontendRenames(array $names, array $options): int
{
    if ($names === []) {
        return 0;
    }

    $list = (string) tempnam(sys_get_temp_dir(), 'frontend-renames');
    file_put_contents($list, implode("\n", array_map(fn (DeclaredName $declared) => frontendRenameLine($declared, $options), $names))."\n");
    passthru('node '.escapeshellarg(__DIR__.'/rename-frontend.cjs').' --list='.escapeshellarg($list), $code);
    unlink($list);

    return $code;
}
