<?php

declare(strict_types=1);

namespace App\Processes;

use App\Access\Contracts\ShellAdmission;
use App\Bus\Contracts\CommandClassifier;
use App\Bus\Contracts\ResultReceiptGate;
use App\Processes\Contracts\ShellCommandParser;
use App\Processes\Exceptions\ProcessesServiceMissing;
use Illuminate\Contracts\Container\Container;

/**
 * The services every shell command goes through: parser, classifier, admission, result publisher and the
 * receipt gate. Start-up fails by name when one is not bound; there is no fallback that lets a command through.
 */
final readonly class RequiredServiceSet
{
    private const array SERVICES = [
        ShellCommandParser::class,
        CommandClassifier::class,
        ShellAdmission::class,
        ReceiptPublisher::class,
        ResultReceiptGate::class,
    ];

    /**
     * @throws ProcessesServiceMissing
     */
    public static function assertBound(Container $container): void
    {
        foreach (self::SERVICES as $service) {
            if (! $container->bound($service)) {
                throw ProcessesServiceMissing::for($service);
            }
        }
    }
}
