<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * What one PHP file's syntax tree says about it, as the affected-test selection reads it.
 */
final readonly class FileSummary
{
    /**
     * @param  list<string>  $declares  the classes, interfaces, traits and enums the file declares
     * @param  list<string>  $names  every fully qualified class name the file mentions
     * @param  list<string>  $serves  the interfaces its classes implement and the types their handle or __invoke take
     * @param  list<list<string>>  $links  the classes one call names together, such as an interface and its binding
     * @param  list<string>  $testMethods  the test methods of a test class
     * @param  list<string>  $definesRoutes  the route names a route file defines
     * @param  list<string>  $usesRoutes  the route names the file asks for
     * @param  list<string>  $tables  the database tables a migration creates or changes, or a model maps
     * @param  list<string>  $groups  the PHPUnit groups its classes carry
     * @param  list<string>  $configKeys  the config keys the file reads, such as journal.accounts.root
     * @param  list<string>  $imports  what the imports of a file of the frontend name, as they stand there
     * @param  string  $extends  the class its first class extends, or an empty string
     */
    public function __construct(
        public array $declares = [],
        public array $names = [],
        public array $serves = [],
        public array $links = [],
        public array $testMethods = [],
        public array $definesRoutes = [],
        public array $usesRoutes = [],
        public array $tables = [],
        public array $groups = [],
        public string $extends = '',
        public array $configKeys = [],
        public array $imports = [],
    ) {}
}
