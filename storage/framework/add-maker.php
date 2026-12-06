<?php
// One-off: appends a value maker to a resolver. Args: resolver file, model short, maker, params, param names, summary, return type, body expression.
[$_, $file, $model, $maker, $params, $names, $summary, $type, $expr] = $argv;
$c = file_get_contents($file);
$reader = 'read'.ucfirst($maker);
$args = $names === '' ? '$query' : '$query, '.$names;
$readerParams = $params === '' ? 'JournalBuilder $query' : 'JournalBuilder $query, '.$params;
$text = <<<PHP

    /**
     * $summary
     *
     * @return {$model}Resolver<$type>
     */
    public static function $maker($params): self
    {
        return new self(static fn (JournalBuilder \$query) => self::$reader($args));
    }

    /**
     * @param  JournalBuilder<$model>  \$query
     */
    private static function $reader($readerParams): $type
    {
        return $expr;
    }
}

PHP;
$c = rtrim(substr($c, 0, strrpos($c, '}')))."\n".$text;
if (! str_contains($c, "use App\\Support\\Eloquent\\JournalBuilder;")) {
    $c = preg_replace('/^(namespace [^;]+;\n\n)/m', "\$1use App\\Support\\Eloquent\\JournalBuilder;\n", $c, 1);
}
file_put_contents($file, $c);
