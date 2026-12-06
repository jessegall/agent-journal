<?php
// One-off: adds a withScope maker and its @method line to a subject resolver.
// Args: resolver file, model short, maker, params, summary, scope expression on $query.
[$_, $file, $model, $maker, $params, $summary, $expr] = $argv;
$c = file_get_contents($file);
$r = basename($file, '.php');
$type = "ScopedRecords<$model, $r<$model> & RecordResolver<$model>, $r<Option<$model>> & OptionResolver<$model>, $r<Collection<int, $model>> & CollectionResolver<$model>, $r<LengthAwarePaginator<int, $model>> & PaginatorResolver<$model>>";
$method = " * @method static $type $maker($params)\n";
$c = preg_replace('/( \*\/\n(?:#\[[^\n]*\n)*(?:final |abstract )?class '.$r.' )/', $method.'$1', $c, 1, $n);
if ($n !== 1) { fwrite(STDERR, "class docblock not found in $file\n"); exit(1); }
$scope = 'scope'.ucfirst($maker);
$text = <<<PHP

    /**
     * $summary
     *
     * @return $type
     */
    protected static function $scope($params): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder \$query) => $expr);
    }
}

PHP;
$c = rtrim(substr($c, 0, strrpos($c, '}')))."\n".$text;
foreach (['App\Support\Resolver\ScopedRecords', 'App\Support\Resolver\Contracts\RecordResolver', 'App\Support\Resolver\Contracts\OptionResolver', 'App\Support\Resolver\Contracts\CollectionResolver', 'App\Support\Resolver\Contracts\PaginatorResolver', 'PhpOption\Option', 'Illuminate\Support\Collection', 'Illuminate\Pagination\LengthAwarePaginator', 'App\Support\Eloquent\JournalBuilder'] as $class) {
    $short = substr($class, strrpos($class, '\\') + 1);
    if (! preg_match('/^use [^;]*\\\\'.$short.';/m', $c)) {
        $c = preg_replace('/^(namespace [^;]+;\n\n)/m', '$1use '.$class.";\n", $c, 1);
    }
}
file_put_contents($file, $c);
