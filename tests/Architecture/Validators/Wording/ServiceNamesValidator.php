<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A class that carries out the operations of one subject is named <Subject>Service, never with a suffix of its own: a
 * Support class whose name ends in a gerund fails, unless it is on the list of those that are no service. Each fault is
 * "class name<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class ServiceNamesValidator extends CodeValidator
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

    /**
     * The support file.
     */
    private const string SUPPORT_FILE = '~/(?:app|domain/(?:Core/)?[^/]+/src)/Support/[^/]*ing\.php$~';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'service-names:1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $name = basename($file->path, '.php');
        $isSupport = self::regexMatch(self::SUPPORT_FILE, $file->path) === 1;

        if (! $isSupport || array_key_exists($name, self::NOT_SERVICES)) {
            return [];
        }

        return [
            "{$name}\tis named with a gerund alone; name it <Subject>Service",
        ];
    }

    #[Override]
    public function message(): string
    {
        return 'Name a class that carries out the operations of one subject <Subject>Service.';
    }

    // ----------[ Tests ]----------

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
                        'a support class named with a gerund fails, a listed gerund and a service name pass',
                        [
                            'tests/Fixtures/ServiceNamesValidator/app/Support/Hosting.php',
                            'tests/Fixtures/ServiceNamesValidator/app/Support/TextReading.php',
                            'tests/Fixtures/ServiceNamesValidator/app/Support/PackageService.php',
                        ],
                        [
                            "Hosting\tis named with a gerund alone; name it <Subject>Service",
                        ],
                    ),
                ];
            }
        };
    }
}
