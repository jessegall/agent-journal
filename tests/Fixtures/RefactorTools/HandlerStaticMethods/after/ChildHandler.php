<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandlerStaticMethods;

final class ChildHandler extends BaseHandler implements CommandHandler
{
    public function handle(string $title): string
    {
        return $this->keyOf($title);
    }
}
