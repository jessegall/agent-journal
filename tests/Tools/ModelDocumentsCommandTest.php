<?php

declare(strict_types=1);

namespace Tests\Tools;

use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Illuminate\Contracts\Console\Kernel;
use Tests\Fixtures\ModelDocuments\UnreadableModel;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tools\ModelDocs\ModelDocumentsCommand;

#[TestSubject(ModelDocumentsCommand::class)]
final class ModelDocumentsCommandTest extends EngineTestCase
{
    public function test_a_model_it_cannot_read_fails_the_command(): void
    {
        $this->app->bind(ModelsCommand::class, ModelDocumentsCommand::class);

        $file = (string) tempnam(sys_get_temp_dir(), 'model-documents-');

        $arguments = [
            'model' => [UnreadableModel::class],
            '--nowrite' => true,
            '--filename' => $file,
            '--no-interaction' => true,
        ];

        $exitCode = $this->app->make(Kernel::class)->call('ide-helper:models', $arguments);

        $this->assertSame(1, $exitCode);

        unlink($file);
    }
}
