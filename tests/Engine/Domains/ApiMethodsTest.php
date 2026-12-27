<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\Contracts\DomainApi;
use Illuminate\Filesystem\Filesystem;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\Domains\ApiMethodValidator;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DomainApi::class)]
final class ApiMethodsTest extends EngineTestCase
{
    public function test_every_method_of_an_api_is_a_general_find_or_dispatches_one_command(): void
    {
        $files = $this->app->make(Filesystem::class);
        $apis = [
            ...$files->glob(base_path('domain/*/src/*Api.php')),
            ...$files->glob(base_path('domain/Core/*/src/*Api.php')),
        ];

        $rule = new ApiMethodValidator();
        $found = $rule->validate(CodeValidatorRegistry::findingsByFile($rule, $apis));

        $this->assertGreaterThan(5, count($apis));
        $this->assertSame([], $found, $rule->message());
    }
}
