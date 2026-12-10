<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\ModelClasses;
use Tests\Architecture\Support\ModelSections;
use Tests\Support\ScanCache\ParsedFile;

/**
 * An Eloquent model's methods sit in marked sections in a fixed order, each holding one kind of method. Per file it
 * gives the faults of each model's sections, the row builders only one constructor calls, and how often each
 * Class::method( is written; across files it names a builder only when nothing outside the model calls it.
 *
 * @extends ArchitectureValidator<list<mixed>>
 */
final readonly class ModelSectionValidator extends ArchitectureValidator
{
    private const string STATIC_CALL = '/\b([A-Z]\w*)::([a-z]\w*)\(/';

    public function key(): string
    {
        return 'model-sections:1';
    }

    public function collect(ParsedFile $file): array
    {
        $facts = [];

        if (self::regexMatchAll(self::STATIC_CALL, $file->code, $calls, PREG_SET_ORDER) > 0) {
            $facts[] = ['calls', $this->countsOf($calls)];
        }

        foreach (ModelClasses::in($file) as $model) {
            foreach (ModelSections::faultsOf($file->code, $model) as $fault) {
                [$line, $text] = explode("\t", $fault, 2);
                $facts[] = ['fault', (int) $line, $text];
            }

            $name = $model->name?->toString() ?? '';

            foreach (ModelSections::builderCandidates($file->code, $model) as [$line, $builder, $constructor]) {
                $facts[] = ['builder', $line, $name, $builder, $constructor];
            }
        }

        return $facts;
    }

    public function message(): string
    {
        return 'Sort the model methods into their sections: run composer lint.';
    }

    /**
     * The faults of the models' sections as "file:line<TAB>fault", from each file's facts.
     *
     * @param  array<string, list<list<mixed>>>  $factsByFile
     * @return list<string>
     */
    public static function faultsOf(array $factsByFile): array
    {
        $counts = [];

        foreach ($factsByFile as $facts) {
            foreach ($facts as $fact) {
                if ($fact[0] === 'calls') {
                    foreach ($fact[1] as $call => $count) {
                        $counts[$call] = ($counts[$call] ?? 0) + $count;
                    }
                }
            }
        }

        $faults = [];

        foreach ($factsByFile as $file => $facts) {
            foreach ($facts as $fact) {
                $fault = match ($fact[0]) {
                    'fault' => $fact[2],
                    'builder' => self::builderFault($fact, $counts),
                    default => null,
                };

                if ($fault !== null) {
                    $faults[] = "{$file}:{$fact[1]}\t{$fault}";
                }
            }
        }

        return $faults;
    }

    /**
     * The fault of a builder only one constructor of its model calls, or none when something outside calls it.
     *
     * @param  list<mixed>  $builder
     * @param  array<string, int>  $counts
     */
    private static function builderFault(array $builder, array $counts): string|null
    {
        [, , $model, $name, $constructor] = $builder;

        if (($counts["{$model}::{$name}"] ?? 0) > 0) {
            return null;
        }

        return "builder {$name} serves only the constructor {$constructor}: inline it";
    }

    /**
     * How often each Class::method( is written, by "Class::method".
     *
     * @param  list<list<string>>  $calls
     * @return array<string, int>
     */
    private function countsOf(array $calls): array
    {
        $counts = [];

        foreach ($calls as [, $class, $method]) {
            $key = "{$class}::{$method}";
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return $counts;
    }
}
