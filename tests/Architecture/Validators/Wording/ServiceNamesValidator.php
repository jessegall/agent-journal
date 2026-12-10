<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A class that carries out the operations of one subject is named <Subject>Service, never with a suffix of its own: a
 * Support class whose name ends in a gerund fails, unless it is on the list of those that are no service. Each fault is
 * "class name<TAB>fault".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ServiceNamesValidator extends ArchitectureValidator
{
    /**
     * Support classes named with a gerund that are no service, each with what it is.
     */
    private const array NOT_SERVICES = [
        'ArrangementSetting' => 'the configured arrangement, a value read once',
        'AuditPruning' => 'the result of one audit prune',
        'CommandNesting' => 'the nesting depth of the request in hand',
        'DispatcherFactStaging' => 'an implementation of the FactStaging contract',
        'OpenTiming' => 'an implementation of the VerificationTiming contract',
        'PhaseTiming' => 'an implementation of the VerificationTiming contract',
        'TextReading' => 'a bounded read of a text, a value',
        'RecordReading' => 'a bounded read of a document or report, a value',
        'ActorProvisioning' => 'the only implementation of the ActorProvisioning contract, named after it',
    ];

    private const string SUPPORT_FILE = '~/(?:app|domain/[^/]+/src)/Support/[^/]*ing\.php$~';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'service-names:1';
    }

    public function collect(ParsedFile $file): array
    {
        $name = basename($file->path, '.php');
        $isSupport = self::regexMatch(self::SUPPORT_FILE, $file->path) === 1;

        if (! $isSupport || array_key_exists($name, self::NOT_SERVICES)) {
            return [];
        }

        return ["{$name}\tis named with a gerund alone; name it <Subject>Service"];
    }

    public function message(): string
    {
        return 'Name a class that carries out the operations of one subject <Subject>Service.';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a support class named with a gerund fails, a listed gerund and a service name pass',
                        [
                            'tests/Deprecated/Fixtures/ServiceNamesValidator/app/Support/Hosting.php',
                            'tests/Deprecated/Fixtures/ServiceNamesValidator/app/Support/TextReading.php',
                            'tests/Deprecated/Fixtures/ServiceNamesValidator/app/Support/PackageService.php',
                        ],
                        ["Hosting\tis named with a gerund alone; name it <Subject>Service"],
                    ),
                ];
            }
        };
    }
}
