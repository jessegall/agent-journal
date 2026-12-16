<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The environment variables the setup writes (.env.example) and the ones the journal's config, compose.yaml, the
 * frontend, the scripts and the Dockerfiles read, as "written" and "read" facts; a test sets one against the other.
 *
 * @extends CodeValidator<array{kind: string, name: string}>
 */
final readonly class EnvironmentVariableValidator extends CodeValidator
{
    /**
     * Where each kind of file is read: the pattern of its path from the project, the pattern of the variable names it
     * holds and the kind of fact they make.
     */
    private const array READS = [
        [
            '#^\.env\.example$#',
            '/^([A-Z][A-Z0-9_]*)=/m',
            'written',
        ],
        [
            '#^(?:vendor/laravel/framework/)?config/[^/]+\.php$#',
            "/env\\('([A-Z0-9_]+)'/",
            'read',
        ],
        [
            '#^compose\.yaml$#',
            '/\$\{([A-Z][A-Z0-9_]*)/',
            'read',
        ],
        [
            '#^(?:resources/js/|domain/(?:Core/)?[^/]+/resources/js/).*\.ts$#',
            '/(VITE_[A-Z0-9_]+)/',
            'read',
        ],
        [
            '#^(?:scripts|\.docker)/.*\.sh$#',
            '/\$\{?([A-Z][A-Z0-9_]*)/',
            'read',
        ],
        [
            '#^(?:scripts|\.docker)/.*\.sh$#',
            '/read_setting ([A-Z][A-Z0-9_]*)/',
            'read',
        ],
        [
            '#^\.docker/.*Dockerfile$#',
            '/^ARG ([A-Z][A-Z0-9_]*)/m',
            'read',
        ],
    ];

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'environment-variables:1';
    }

    #[Override]
    public function fileNames(): array
    {
        return [
            '*.php',
            '*.ts',
            '*.sh',
            'Dockerfile',
            'compose.yaml',
            '.env.example',
        ];
    }

    #[Override]
    public function paths(): array
    {
        $paths = [
            '.env.example',
            'compose.yaml',
            'config',
            'vendor/laravel/framework/config',
        ];

        $folders = [
            'resources/js',
            'domain',
            'scripts',
            '.docker',
        ];

        return array_map(base_path(...), [...$paths, ...$folders]);
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);
        $facts = [];

        foreach (self::READS as [$location, $pattern, $type]) {
            if (self::regexMatch($location, $relative) !== 1) {
                continue;
            }

            self::regexMatchAll($pattern, $file->code, $matches);

            foreach ($matches[1] as $name) {
                $facts[] = [
                    'kind' => $type,
                    'name' => $name,
                ];
            }
        }

        return $facts;
    }

    #[Override]
    public function message(): string
    {
        return 'Read each variable the setup writes in the config, compose.yaml, the frontend or a script, '
            .'or stop writing it.';
    }

    // ----------[ Tests ]----------

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            // Variables Docker Compose reads itself, not through compose.yaml.

            /**
             * The compose declared.
             */
            private const array COMPOSE_DECLARED = [
                'COMPOSE_PROFILES',
                'COMPOSE_PROJECT_NAME',
            ];

            public function test_every_variable_the_setup_writes_is_read(): void
            {
                $unread = array_values(array_diff($this->namesOf('written'), $this->namesOf('read'), self::COMPOSE_DECLARED));

                $this->assertSame([], $unread, 'Written by the setup and read by nothing: '.implode(', ', $unread));
            }

            /**
             * @param  string  $type
             * @return list<string>
             */
            private function namesOf(string $type): array
            {
                $facts = array_filter(
                    CodeValidatorRegistry::findingsOf(EnvironmentVariableValidator::class),
                    fn (array $fact) => $fact['kind'] === $type,
                );

                return array_values(array_unique(array_column($facts, 'name')));
            }
        };
    }
}
