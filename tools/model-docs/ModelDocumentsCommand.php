<?php

declare(strict_types=1);

namespace Tools\ModelDocs;

use App\Engine\Options\Option;
use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Override;
use ReflectionMethod;
use ReflectionParameter;
use UnitEnum;

/**
 * The ide-helper models command, writing a parameter that defaults to a new object, such as new None(), as that object.
 */
final class ModelDocumentsCommand extends ModelsCommand
{
    /**
     * Whether an error was reported during the run.
     */
    private bool $hasFailed = false;

    /**
     * {@inheritDoc}
     *
     * @return int
     */
    #[Override]
    public function handle()
    {
        $this->hasFailed = false;

        if ($this->callSilently('migrate:status', ['--pending' => '1']) !== self::SUCCESS) {
            $this->error('The database lacks migrations, so their columns would be written as unknown. Migrate it first.');

            return self::FAILURE;
        }

        parent::handle();

        if ($this->hasFailed) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * {@inheritDoc}
     *
     * @param  string  $string
     * @param  int|string|null  $verbosity
     * @return void
     */
    #[Override]
    public function error($string, $verbosity = null)
    {
        $this->hasFailed = true;

        parent::error($string, $verbosity);
    }

    /**
     * {@inheritDoc}
     *
     * @param  ReflectionMethod  $method
     * @return list<string>
     */
    #[Override]
    public function getParameters($method)
    {
        $parameters = [];

        foreach ($method->getParameters() as $parameter) {
            $parameters[] = $this->parameterCode($method, $parameter);
        }

        return $parameters;
    }

    /**
     * The parameter as its doc line writes it: its type, its name and its default.
     */
    private function parameterCode(ReflectionMethod $method, ReflectionParameter $parameter): string
    {
        $pieces = [];
        $prefix = $parameter->isVariadic() ? '...$' : '$';

        foreach (Option::fromValue($this->getParamType($method, $parameter)) as $type) {
            $pieces[] = $type;
        }

        $pieces[] = $prefix.$parameter->getName();

        if ($parameter->isOptional() && $parameter->isDefaultValueAvailable()) {
            $pieces[] = '=';
            $pieces[] = self::defaultCode($parameter->getDefaultValue());
        }

        return implode(' ', $pieces);
    }

    /**
     * The default value as code: a new object is written as the object it makes.
     */
    private static function defaultCode(mixed $default): string
    {
        return match (true) {
            is_bool($default) => var_export($default, true),
            is_array($default) => '[]',
            $default === null => 'null',
            is_int($default), is_float($default) => (string) $default,
            $default instanceof UnitEnum => '\\'.$default::class.'::'.$default->name,
            is_object($default) => 'new \\'.$default::class.'()',
            default => "'".trim((string) $default)."'",
        };
    }
}
