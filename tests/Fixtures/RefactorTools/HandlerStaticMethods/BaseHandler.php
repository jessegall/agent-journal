<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandlerStaticMethods;

abstract class BaseHandler
{
    protected static function keyOf(string $title): string
    {
        return strtolower($title);
    }
}
