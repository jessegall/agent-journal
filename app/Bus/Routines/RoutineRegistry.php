<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutineRegistrationInvalid;
use App\Bus\Routines\Exceptions\RoutineRunMissing;
use App\Bus\Routines\Exceptions\RoutineSignatureInvalid;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use App\Support\Registry;
use Generator;
use Spatie\LaravelData\Data;

final class RoutineRegistry
{
    /**
     * @var Registry<RoutineDefinition>
     */
    private Registry $routines;

    /**
     * @var Registry<ActionDefinition>
     */
    private Registry $actions;

    /**
     * @var Registry<class-string<PayloadCodec>>
     */
    private Registry $codecs;

    /**
     * @var Registry<UpdateDefinition>
     */
    private Registry $updates;

    public function __construct()
    {
        $missing = RoutineRegistrationInvalid::missing(...);
        $repeated = RoutineRegistrationInvalid::repeated(...);
        $this->routines = Registry::once($missing, $repeated);
        $this->actions = Registry::once($missing, $repeated);
        $this->codecs = Registry::once($missing, $repeated);
        $this->updates = Registry::once($missing, $repeated);
    }

    /**
     * @param  class-string<Data>  $input
     * @param  class-string<PayloadCodec>  $codec
     */
    public function inputCodec(string $input, int $version, string $codec): void
    {
        $type = new RoutineType($input, $version);
        $this->codecs->put($type->key(), $codec);
    }

    /**
     * @param  class-string<Routine>  $routine
     * @param  class-string<Data>  $input
     * @param  string|list<string>  $output
     */
    public function routine(string $name, int $version, string $routine, string $input, string|array $output): void
    {
        $class = Reflector::of($routine);

        if (! $class->hasMethod('run')) {
            throw RoutineRunMissing::forClass($routine);
        }

        $run = $class->method('run');
        self::checkMethod($run, [$input], Generator::class);

        if ($run->declaringClass()->name() !== $routine || ! $class->isInstantiable()) {
            throw RoutineSignatureInvalid::forMethod($routine, 'run');
        }

        $inputType = new RoutineType($input, $version);
        $this->codec($inputType);
        $signature = $this->outputTypes($output, $version);
        $type = new RoutineType($name, $version);
        $this->routines->put($type->key(), new RoutineDefinition($type, $routine, $input, $signature));
    }

    /**
     * @param  class-string  $input
     * @param  class-string<PayloadCodec>  $codec
     * @param  class-string  $handler
     * @param  string|list<string>  $output
     */
    public function action(
        string $name,
        int $version,
        string $input,
        string $codec,
        string $handler,
        string|array $output,
    ): void {
        $class = Reflector::of($handler);

        if (! $class->hasMethod('run') || ! $class->isInstantiable()) {
            throw RoutineSignatureInvalid::forMethod($handler, 'run');
        }

        $run = $class->method('run');
        self::checkMethod($run, [$input, ActionIdentity::class], ActionResult::class);
        $type = new RoutineType($name, $version);
        $signature = $this->outputTypes($output, $version);
        $registration = new ActionDefinition($type, $input, $codec, $handler, $signature);
        $key = $type->key();

        if ($this->actions->has($key)) {
            throw RoutineRegistrationInvalid::repeated($key);
        }

        $this->actions->put($input, $registration);
        $this->actions->put($key, $registration);
    }

    /**
     * @param  class-string<Data>  $input
     * @param  string|list<string>  $output
     */
    public function update(RoutineType $routine, RoutineType $update, string $input, string|array $output): void
    {
        $definition = $this->definition($routine);
        $class = Reflector::of($definition->routine);

        if (! $class->hasMethod($update->name)) {
            throw RoutineSignatureInvalid::forMethod($definition->routine, $update->name);
        }

        $method = $class->method($update->name);
        self::checkMethod($method, [$input], Generator::class);

        if ($method->attributes(Update::class)->first()->isEmpty()) {
            throw RoutineSignatureInvalid::forMethod($definition->routine, $update->name);
        }

        $this->codec(new RoutineType($input, $update->version));
        $signature = $this->outputTypes($output, $update->version);
        $key = $this->updateKey($routine, $update);
        $this->updates->put($key, new UpdateDefinition($update, $input, $signature));
    }

    public function updateDefinition(RoutineType $routine, RoutineType $update): UpdateDefinition
    {
        $key = $this->updateKey($routine, $update);

        return $this->updates->get($key);
    }

    private function updateKey(RoutineType $routine, RoutineType $update): string
    {
        return $routine->key().'/'.$update->key();
    }

    public function actionDefinition(RoutineType $type): ActionDefinition
    {
        return $this->actions->get($type->key());
    }

    public function definition(RoutineType $type): RoutineDefinition
    {
        return $this->routines->get($type->key());
    }

    public function forAction(Action $action): ActionDefinition
    {
        return $this->actions->get($action->input::class);
    }

    /**
     * @return class-string<PayloadCodec>
     */
    public function codec(RoutineType $type): string
    {
        return $this->codecs->get($type->key());
    }

    /**
     * @param  list<string>  $inputs
     */
    private static function checkMethod(ReflectedMethod $method, array $inputs, string $output): void
    {
        $parameters = $method->parameters();
        $return = $method->returnType();

        if (! $method->isPublicInstance() || $method->isAbstract()
            || $return->isEmpty() || $return->get()->allowsNull || ! $return->get()->isNamedAs($output)
            || count($parameters) !== count($inputs)) {
            throw RoutineSignatureInvalid::forMethod($method->declaringClass()->name(), $method->name());
        }

        foreach ($parameters as $index => $parameter) {
            $type = $parameter->type();

            if ($type->isEmpty() || $type->get()->allowsNull
                || ! $type->get()->isNamedAs($inputs[$index]) || $parameter->isOptional()
                || $parameter->isPassedByReference() || $parameter->isVariadic()) {
                throw RoutineSignatureInvalid::forMethod($method->declaringClass()->name(), $method->name());
            }
        }
    }

    /**
     * @param  string|list<string>  $output
     * @return list<string>
     */
    private function outputTypes(string|array $output, int $version): array
    {
        $declared = is_string($output) ? [$output] : $output;
        $types = array_values(array_unique($declared));

        foreach ($types as $name) {
            if (ScalarType::tryFrom($name) === null) {
                $this->codec(new RoutineType($name, $version));
            }
        }

        sort($types);

        return $types;
    }
}
