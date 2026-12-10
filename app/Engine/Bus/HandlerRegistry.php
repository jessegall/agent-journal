<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Exceptions\HandlerMissing;
use App\Engine\Domains\DomainRegistry;
use ReflectionClass;

/**
 * Which handler runs which command, read from the #[Handles] of every handler the domains list.
 */
final class HandlerRegistry
{
    /**
     * @var array<class-string<Command>, class-string<CommandHandler>>|null
     */
    private array|null $handlers = null;

    public function __construct(private readonly DomainRegistry $domains) {}

    /**
     * @param  class-string<Command>  $command
     * @return class-string<CommandHandler>
     */
    public function handlerOf(string $command): string
    {
        return $this->all()[$command] ?? throw HandlerMissing::for($command);
    }

    /**
     * @return array<class-string<Command>, class-string<CommandHandler>>
     */
    private function all(): array
    {
        if ($this->handlers !== null) {
            return $this->handlers;
        }

        $handlers = [];

        foreach ($this->domains->domains() as $domain) {
            foreach ($domain->handlers() as $handler) {
                $handlers[self::commandOf($handler)] = $handler;
            }
        }

        return $this->handlers = $handlers;
    }

    /**
     * @param  class-string<CommandHandler>  $handler
     * @return class-string<Command>
     */
    private static function commandOf(string $handler): string
    {
        $attributes = new ReflectionClass($handler)->getAttributes(Handles::class);

        return $attributes[0]->newInstance()->command;
    }
}
