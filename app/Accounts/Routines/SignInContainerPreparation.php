<?php

declare(strict_types=1);

namespace App\Accounts\Routines;

use App\Accounts\Models\SignInAttempt;
use App\Accounts\Routines\Data\SignInInput;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\RoutineRecord;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\Contracts\ContainerSignIn;
use App\Drivers\Contracts\SignInProtocol;
use App\Drivers\DriverService;
use Carbon\CarbonImmutable;
use PhpOption\Option;

final readonly class SignInContainerPreparation
{
    public const string ATTEMPT_LABEL = 'journal.sign-in-attempt';

    public function __construct(private DriverService $drivers, private SignInFolderService $folders) {}

    /**
     * @return Option<SignInAttempt>
     */
    public function read(SignInInput $input): Option
    {
        $reader = RoutineRecord::reader(ReadSignInAttempt::class, $input);

        return $reader->read();
    }

    public function attempt(SignInInput $input): SignInAttempt
    {
        return $this->read($input)->getOrThrow(RoutineActionFailed::withCode('sign_in_unavailable'));
    }

    public function live(SignInInput $input): SignInAttempt
    {
        $attempt = $this->attempt($input);

        if ($this->hasClosedAttempt($attempt)) {
            throw RoutineActionFailed::withCode('sign_in_ended');
        }

        return $attempt;
    }

    public function protocol(SignInAttempt $attempt): ContainerSignIn
    {
        $protocol = $this->drivers->signInProtocolOf($attempt->driver, $attempt->method);

        if (! $this->isContainerSignIn($protocol)) {
            throw RoutineActionFailed::withCode('sign_in_method_unavailable');
        }

        return $protocol;
    }

    public function describe(SignInAttempt $attempt): ContainerStart
    {
        $protocol = $this->protocol($attempt);
        $driver = $this->drivers->containerDriver($attempt->driver);
        $mounts = $this->mountsFor($attempt, $protocol);
        $name = self::nameOf($attempt);

        return new ContainerStart(
            image: $driver->name(),
            name: $name,
            command: $protocol->command(),
            mounts: $mounts,
            labels: [self::ATTEMPT_LABEL => $attempt->id],
        );
    }

    /**
     * @return list<Mount>
     */
    private function mountsFor(SignInAttempt $attempt, ContainerSignIn $protocol): array
    {
        $config = $this->folders->configuration($attempt);
        $reply = $this->folders->replies($attempt);
        $replyTarget = dirname(ContainerSignIn::REPLY_FILE);
        $configMount = new Mount($this->folders->hostPath($config), $protocol->configFolder(), false);
        $replyMount = new Mount($this->folders->hostPath($reply), $replyTarget, true);

        return [
            $configMount,
            $replyMount,
        ];
    }

    public static function nameOf(SignInAttempt $attempt): string
    {
        return 'journal-sign-in-'.strtolower($attempt->id);
    }

    /** @phpstan-assert-if-true ContainerSignIn $protocol */
    private function isContainerSignIn(SignInProtocol $protocol): bool
    {
        return $protocol instanceof ContainerSignIn;
    }

    private function hasClosedAttempt(\App\Accounts\Models\SignInAttempt $attempt): bool
    {
        return ! $attempt->isLive() || $attempt->hasExpired(CarbonImmutable::now());
    }
}
