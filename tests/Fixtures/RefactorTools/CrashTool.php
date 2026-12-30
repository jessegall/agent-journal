<?php

declare(strict_types=1);

require dirname(__DIR__, 3).'/vendor/autoload.php';

use Illuminate\Container\Container;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\Refactorer;
use Tools\Refactoring\PHP\Support\RefactorTool;

Refactorer::guardFailures();
register_shutdown_function(static fn () => exit(0));

$tool = new class extends RefactorTool
{
    protected function steps(): array
    {
        return [static function (CodebaseTree $tree): void {
            trigger_error('fixture crash', E_USER_ERROR);
        }];
    }

    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase {};
    }
};

new Refactorer(new Container())->run([$tool], new CodebaseTree([]), new Committer(false));
