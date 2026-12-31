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

    public function test_a_database_that_lacks_a_migration_fails_the_command(): void
    {
        $this->app->bind(ModelsCommand::class, ModelDocumentsCommand::class);

        $folder = sys_get_temp_dir().'/pending-migration-'.uniqid();

        mkdir($folder);

        $migration = '<?php return new class extends Illuminate\\Database\\Migrations\\Migration {};';

        file_put_contents($folder.'/2099_01_01_000000_never_run.php', $migration);

        $this->app->make('migrator')->path($folder);

        $this->artisan('ide-helper:models', ['--nowrite' => true, '--no-interaction' => true])
            ->expectsOutputToContain('The database lacks migrations')
            ->assertExitCode(1);

        unlink($folder.'/2099_01_01_000000_never_run.php');
        rmdir($folder);
    }
}
