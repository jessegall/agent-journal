<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Autoload;

use App\Deprecated\Providers\FilesServiceProvider;
use App\Deprecated\Support\Bootstrap\Psr4ClassNameReader;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\ProjectCode;
use Illuminate\Console\Command;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;

/**
 * Each application owns the code it read at boot and shares it within that application.
 */
final class ReadOncePerApplicationTest extends TestCase
{
    private Container $previousContainer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }

    public function test_composer_roots_and_project_reads_belong_to_one_application(): void
    {
        $first = $this->application();
        $names = $first->make(Psr4ClassNameReader::class);
        $code = $first->make(ProjectCode::class);

        $this->assertSame($names, $first->make(Psr4ClassNameReader::class));
        $this->assertSame($code, ProjectCode::current());

        $second = $this->application();

        $this->assertNotSame($names, $second->make(Psr4ClassNameReader::class));
        $this->assertNotSame($code, $second->make(ProjectCode::class));
    }

    public function test_a_folder_is_read_once_and_replies_the_same_classes(): void
    {
        $application = $this->application();
        $folder = $application->basePath('app/*/Console');
        $first = ProjectCode::in($folder, Command::class);

        $this->assertNotSame([], $first);
        $this->assertSame($first, ProjectCode::in($folder, Command::class));
        $this->assertSame(1, ProjectCode::current()->readCount(FilePath::in(RootFolder::Project, 'app/*/Console/*.php')));
    }

    private function application(): Application
    {
        $application = new Application(dirname(__DIR__, 3));
        $application->register(FilesServiceProvider::class);

        return $application;
    }
}
