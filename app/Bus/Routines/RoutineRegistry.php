<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Contracts\PipelineRoutine;
use App\Bus\Routines\Enums\ScalarType;
use App\Bus\Routines\Exceptions\RoutineRegistrationInvalid;
use App\Bus\Routines\Exceptions\RoutineRunMissing;
use App\Bus\Routines\Exceptions\RoutineSignatureInvalid;
use App\Support\Reflection\Contracts\ReflectorFactory;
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

    /**
     * @var Registry<LeafDefinition>
     */
    private Registry $leaves;

    public function __construct(private readonly ReflectorFactory $reflection)
    {
        $missing = RoutineRegistrationInvalid::missing(...);
        $repeated = RoutineRegistrationInvalid::repeated(...);
        $this->routines = Registry::once($missing, $repeated);
        $this->actions = Registry::once($missing, $repeated);
        $this->codecs = Registry::once($missing, $repeated);
        $this->updates = Registry::once($missing, $repeated);
        $this->leaves = Registry::once($missing, $repeated);
    }

    /**
     * @param  class-string<Data>  $input
     * @param  class-string<PayloadCodec>  $codec
     */
    public function inputCodec(string $input, int $version, string $codec = RoutineDataCodec::class): void
    {
        $type = new RoutineType($input, $version);
        $this->codecs->put($type->key(), $codec);
    }

    /**
     * @param  list<class-string<Data>>  $payloads
     */
    public function dataCodecs(int $version, array $payloads): void
    {
        foreach ($payloads as $payload) {
            $this->inputCodec($payload, $version);
        }
    }

    /**
     * @param  list<array{string, class-string, class-string, string|list<string>}>  $actions
     */
    public function dataActions(int $version, array $actions): void
    {
        foreach ($actions as [$name, $input, $handler, $output]) {
            $this->action($name, $version, $input, $handler, $output);
        }
    }

    /**
     * @param  class-string<Routine>  $routine
     * @param  class-string<Data>  $input
     * @param  string|list<string>  $output
     */
    public function routine(string $name, int $version, string $routine, string $input, string|array $output): void
    {
        $this->assertRoutineMethod($routine, $input);
        $inputType = new RoutineType($input, $version);
        $this->codec($inputType);
        $signature = $this->outputTypes($output, $version);
        $this->validatePipeline($routine, $input, $signature);
        $type = new RoutineType($name, $version);
        $this->routines->put($type->key(), new RoutineDefinition($type, $routine, $input, $signature));
    }

    /**
     * @param  class-string<Routine>  $routine
     */
    private function assertRoutineMethod(string $routine, string $input): void
    {
        $class = $this->reflection->make($routine);

        if (! $class->hasMethod('run')) {
            throw RoutineRunMissing::forClass($routine);
        }

        $run = $this->generatorMethod($class, 'run', [$input]);

        if ($this->hasInheritedRunMethod($run, $routine)) {
            throw RoutineSignatureInvalid::forMethod($routine, 'run');
        }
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
        string $handler,
        string|array $output,
        string $codec = RoutineDataCodec::class,
    ): void {
        $usesIdentity = $this->actionUsesIdentity($handler, $input);
        $type = new RoutineType($name, $version);
        $signature = $this->outputTypes($output, $version);
        $registration = new ActionDefinition($type, $input, $codec, $handler, $signature, $usesIdentity);
        $this->publishAction($registration);
    }

    /**
     * @param  class-string  $handler
     */
    private function actionUsesIdentity(string $handler, string $input): bool
    {
        $class = $this->reflection->make($handler);

        $method = $this->declaredMethod($class, 'run');
        $usesIdentity = count($method->parameters()) > 1;

        $inputs = $usesIdentity ? [
            $input,
            ActionIdentity::class,
        ] : [$input];

        self::assertMethodShape($method, $inputs, ActionResult::class);

        return $usesIdentity;
    }

    private function publishAction(ActionDefinition $registration): void
    {
        $key = $registration->type->key();

        if ($this->actions->has($key)) {
            throw RoutineRegistrationInvalid::repeated($key);
        }

        $this->actions->put($registration->input, $registration);
        $this->actions->put($key, $registration);
    }

    /**
     * @param  class-string<Data>  $input
     * @param  string|list<string>  $output
     */
    public function update(RoutineType $routine, RoutineType $update, string $input, string|array $output): void
    {
        $this->assertUpdateMethod($routine, $update, $input);
        $this->codec(new RoutineType($input, $update->version));
        $signature = $this->outputTypes($output, $update->version);
        $key = $this->updateKey($routine, $update);
        $this->updates->put($key, new UpdateDefinition($update, $input, $signature));
    }

    private function assertUpdateMethod(RoutineType $routine, RoutineType $update, string $input): void
    {
        $definition = $this->definition($routine);
        $class = $this->reflection->make($definition->routine);

        $method = $this->generatorMethod($class, $update->name, [$input]);

        if ($method->attributes(Update::class)->first()->isEmpty()) {
            throw RoutineSignatureInvalid::forMethod($definition->routine, $update->name);
        }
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

    /**
     * @param  class-string  $pipe
     * @param  string|list<string>  $input
     * @param  string|list<string>  $output
     */
    public function leaf(string $pipe, string|array $input, string|array $output): void
    {
        $class = $this->reflection->make($pipe);

        $inputTypes = RoutineTypeSet::from($input);
        $outputTypes = RoutineTypeSet::from($output);
        $this->generatorMethod($class, 'handle', [$inputTypes->names]);
        $this->leaves->put($pipe, new LeafDefinition($inputTypes, $outputTypes));
    }

    /**
     * @param  class-string  $pipe
     */
    public function leafDefinition(string $pipe): LeafDefinition
    {
        return $this->leaves->get($pipe);
    }

    /**
     * @param  class-string<Routine>  $routine
     * @param  list<string>  $output
     */
    private function validatePipeline(string $routine, string $input, array $output): void
    {
        if (! $this->reflection->is($routine, PipelineRoutine::class)) {
            return;
        }

        $validator = new PipeSignature($this, $this->reflection);
        $in = RoutineTypeSet::from($input);
        $out = $validator->outputOf($routine::pipes(), $in);
        $declared = RoutineTypeSet::from($output);

        if (! $declared->accepts($out)) {
            throw RoutineSignatureInvalid::forMethod($routine, 'run');
        }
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
     * @param  Reflector<object>  $class
     * @param  list<string|list<string>>  $inputs
     */
    private function generatorMethod(Reflector $class, string $name, array $inputs): ReflectedMethod
    {
        $method = $this->declaredMethod($class, $name);
        self::assertMethodShape($method, $inputs, Generator::class);

        return $method;
    }

    /**
     * @param  Reflector<object>  $class
     */
    private function declaredMethod(Reflector $class, string $name): ReflectedMethod
    {
        if ($this->hasUnavailableMethod($class, $name)) {
            $owner = $class->name();

            throw RoutineSignatureInvalid::forMethod($owner, $name);
        }

        return $class->method($name);
    }

    /**
     * @param  list<string|list<string>>  $inputs
     */
    private static function assertMethodShape(ReflectedMethod $method, array $inputs, string $output): void
    {
        $parameters = $method->parameters();
        $return = $method->returnType();
        $owner = $method->declaringClass()->name();
        $name = $method->name();

        if (self::hasInvalidRoutineSignature($method, $return, $output, $parameters, $inputs)) {
            throw RoutineSignatureInvalid::forMethod($owner, $name);
        }

        foreach ($parameters as $index => $parameter) {
            $type = $parameter->type();

            $expected = RoutineTypeSet::from($inputs[$index]);

            if (self::hasInvalidRoutineParameter($type, $expected, $parameter)) {
                throw RoutineSignatureInvalid::forMethod($owner, $name);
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

    private function hasInheritedRunMethod(\App\Support\Reflection\ReflectedMethod $run, string $routine): bool
    {
        return $run->declaringClass()->name() !== $routine;
    }

    /** @param  \App\Support\Reflection\Reflector<*>  $class */
    private function hasUnavailableMethod(\App\Support\Reflection\Reflector $class, string $name): bool
    {
        return ! $class->isInstantiable() || ! $class->hasMethod($name);
    }

    /**
     * @param  \PhpOption\Option<*>  $return
     * @param  array<array-key, mixed>  $parameters
     * @param  array<array-key, mixed>  $inputs
     */
    private static function hasInvalidRoutineSignature(
        \App\Support\Reflection\ReflectedMethod $method,
        \PhpOption\Option $return,
        string $output,
        array $parameters,
        array $inputs,
    ): bool
    {
        return ! $method->isPublicInstance() || $method->isAbstract()
            || $return->isEmpty() || $return->get()->allowsNull || ! $return->get()->isNamedAs($output)
            || count($parameters) !== count($inputs);
    }

    /** @param  \PhpOption\Option<*>  $type */
    private static function hasInvalidRoutineParameter(
        \PhpOption\Option $type,
        \App\Bus\Routines\RoutineTypeSet $expected,
        \App\Support\Reflection\ReflectedParameter $parameter,
    ): bool
    {
        return $type->isEmpty() || $type->get()->allowsNull
            || RoutineTypeSet::from($type->get()->names())->names !== $expected->names || $parameter->isOptional()
            || $parameter->isPassedByReference() || $parameter->isVariadic();
    }
}
