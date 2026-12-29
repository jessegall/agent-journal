<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Stmt\Use_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a handler or model that takes what reaches files, containers or the network, as a command that is done again
 * would do that work again. Each fact is "line<TAB>Class".
 *
 * @extends CodeValidator<string>
 */
final readonly class OutsideWorkValidator extends CodeValidator
{
    /**
     * The imports that still stand, how many in each file. The list only gets shorter.
     */
    private const array LEFT = [
        'domain/Core/Agents/src/Commands/MoveAgentsToAccount/MoveAgentsToAccountHandler.php' => 1,
        'domain/Core/Inboxes/src/Models/Upload.php' => 1,
        'domain/Integrations/src/Commands/RenewIntegrationAccount/RenewIntegrationAccountHandler.php' => 1,
        'domain/Secrets/src/Models/Secret.php' => 1,
    ];

    /**
     * What reaches outside the database.
     */
    private const array OUTSIDE = [
        'App\\Engine\\Docker\\Contracts\\ShortLivedContainerRunner',
        'App\\Engine\\Drivers\\Accounts\\Contracts\\LoginFileWriter',
        'App\\Engine\\Secrets\\Contracts\\SecretStorage',
        'Illuminate\\Contracts\\Filesystem\\Filesystem',
        'Illuminate\\Filesystem\\Filesystem',
        'Illuminate\\Http\\Client\\Factory',
        'Illuminate\\Support\\Facades\\File',
        'Illuminate\\Support\\Facades\\Http',
        'Illuminate\\Support\\Facades\\Process',
        'Illuminate\\Support\\Facades\\Storage',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'outside-work:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('app'), base_path('domain')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! self::isHandlerOrModel($file->path)) {
            return [];
        }

        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Use_::class) as $import) {
            foreach ($import->uses as $use) {
                $class = $use->name->toString();

                if (self::isOutside($class)) {
                    $found[] = "{$use->getStartLine()}\t".class_basename($class);
                }
            }
        }

        return $found;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach ($facts as $path => $imports) {
            $file = Str::after($path, base_path().'/');
            $allowed = self::LEFT[$file] ?? 0;

            if (count($imports) > $allowed) {
                foreach ($imports as $import) {
                    [$line, $class] = explode("\t", $import);

                    $faults[] = "{$file}:{$line} reaches outside the database with {$class}";
                }
            }

            if (count($imports) < $allowed) {
                $faults[] = "{$file} takes less from outside than its line in LEFT: lower it";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A handler or model touches no file, container or network: stage the work before the transaction with '
            .'StagesData, or yield a job for after it. Never add a line to LEFT.';
    }

    /**
     * Whether the file is a command's handler or a model.
     */
    private static function isHandlerOrModel(string $path): bool
    {
        if (str_contains($path, '/Models/')) {
            return true;
        }

        return str_contains($path, '/Commands/') && str_ends_with($path, 'Handler.php');
    }

    /**
     * Whether the class reaches outside the database, by its own name or as a client of a service.
     */
    private static function isOutside(string $class): bool
    {
        return in_array($class, self::OUTSIDE, true) || str_ends_with($class, 'Client');
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a handler that takes the secret store is found',
                        ['tests/Fixtures/OutsideWork/Commands/SealNowHandler.php'],
                        [
                            'tests/Fixtures/OutsideWork/Commands/SealNowHandler.php:7 reaches outside the database with '
                                .'SecretStorage',
                        ],
                    ),
                ];
            }
        };
    }
}
