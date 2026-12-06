<?php
// One-off: adds use lines to a file when missing. Args: file, classes...
$file = $argv[1];
$c = file_get_contents($file);
foreach (array_slice($argv, 2) as $class) {
    $short = substr($class, strrpos($class, '\\') + 1);
    if (preg_match('/^use [^;]*\\\\'.preg_quote($short).';/m', $c)) continue;
    $c = preg_replace('/^(namespace [^;]+;\n\n)/m', '$1use '.$class.";\n", $c, 1);
}
file_put_contents($file, $c);
