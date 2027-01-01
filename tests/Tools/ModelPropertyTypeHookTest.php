<?php

declare(strict_types=1);

namespace Tests\Tools;

use App\Engine\Options\ClearableOption;
use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Tests\Fixtures\ModelDocuments\ClearableMomentModel;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tools\ModelDocs\ModelPropertyTypeHook;

#[TestSubject(ModelPropertyTypeHook::class)]
final class ModelPropertyTypeHookTest extends EngineTestCase
{
    public function test_a_clearable_moment_is_typed_as_the_class_its_cast_gives(): void
    {
        $types = [];
        $command = $this->createStub(ModelsCommand::class);

        $command->method('setProperty')->willReturnCallback(static function (string $name, string $type) use (&$types): void {
            $types[$name] = $type;
        });

        new ModelPropertyTypeHook()->run($command, new ClearableMomentModel());

        $option = '\\'.ClearableOption::class;

        $this->assertSame("{$option}<\\".Carbon::class.'>', $types['created_at']);
        $this->assertSame("{$option}<\\".CarbonImmutable::class.'>', $types['updated_at']);
    }
}
