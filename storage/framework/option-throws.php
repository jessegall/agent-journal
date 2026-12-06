<?php
// One-off: turns "$x = ...getOrElse(null);" followed by "if ($x === null) { throw E; }" into "$x = ...getOrThrow(E);",
// and "...getOrElse(null) ?? throw E" into "...getOrThrow(E)". Prints counts; --apply writes.
$apply = in_array('--apply', $argv, true);
$total = 0;
foreach (array_filter(array_slice($argv, 1), fn ($a) => $a !== '--apply') as $file) {
    $c = file_get_contents($file);
    $pattern = '/^(\s+)(\$\w+) = (.+?)->getOrElse\(null\);\n\n\1if \(\2 === null\) \{\n\1    throw (.+?);\n\1\}\n/ms';
    $n = preg_replace_callback($pattern, function ($m) {
        if (str_contains($m[3], "\n") || str_contains($m[4], "\n")) {
            return $m[0];
        }
        return "{$m[1]}{$m[2]} = {$m[3]}->getOrThrow({$m[4]});\n";
    }, $c, -1, $count1);
    $n = preg_replace('/->getOrElse\(null\) \?\? throw ([^;]+);/', '->getOrThrow($1);', $n, -1, $count2);
    if ($n !== $c) {
        $total += $count1 + $count2;
        echo "$file\n";
        if ($apply) {
            file_put_contents($file, $n);
        }
    }
}
echo "total $total\n";
