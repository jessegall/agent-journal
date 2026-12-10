<?php

declare(strict_types=1);

namespace Tests\Architecture\Support\EntryPoints;

use App\Deprecated\Bus\CommandFrame;
use App\Deprecated\Bus\RegisteredMiddleware;
use App\Deprecated\Support\CommandRegistry;
use App\Engine\Reflection\Reflector;

/**
 * Every middleware a command passes: the frame's own, read from CommandFrame, and each module middleware the booted
 * registry hands any command, each with its one test file under the middleware folder of core or of its domain.
 */
final readonly class MiddlewareEntryList
{
    public function __construct(private CommandRegistry $registry) {}

    /**
     * @return list<EntryPoint>
     */
    public function entries(): array
    {
        $classes = [...CommandFrame::FIRST, CommandFrame::TRANSACTION, ...CommandFrame::INSIDE];

        foreach (array_keys($this->registry->handlerMap()) as $command) {
            $classes = [...$classes, ...array_map(
                fn (RegisteredMiddleware $middleware) => $middleware->middlewareClass(),
                $this->registry->middlewareFor($command),
            )];
        }

        return array_map(function (string $class): EntryPoint {
            $file = Reflector::of($class)->shortName().'Test.php';

            $testLocation = EntryPoint::folderOf($class, EntryType::Middleware)."/{$file}";

            return new EntryPoint(
                EntryType::Middleware,
                $class,
                $testLocation,
            );
        }, array_values(array_unique($classes)));
    }
}
