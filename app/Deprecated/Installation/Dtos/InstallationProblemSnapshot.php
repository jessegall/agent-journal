<?php

declare(strict_types=1);

namespace App\Deprecated\Installation\Dtos;

use App\Deprecated\Installation\Enums\InstallationFaultCode;
use App\Deprecated\Installation\Enums\InstallationServiceType;
use App\Deprecated\Installation\Exceptions\InvalidInstallationSnapshot;
use Carbon\CarbonImmutable;
use JsonException;
use PhpOption\Option;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;
use App\Deprecated\Installation\Dtos\InstallationService;
use App\Deprecated\Installation\Dtos\InstallationSnapshot;
use App\Deprecated\Installation\Dtos\InstallationFailure;

/**
 * The updater's last complete observation of the installation (storage/installation/faults.json, version 1), read
 * once per scan: every configured service by name, or unavailable when the file cannot be trusted as a whole, which
 * keeps what the journal already recorded.
 *
 * @deprecated
 */
final class InstallationProblemSnapshot extends Dto
{
    public const int BYTE_LIMIT = 128 * 1024;

    public const int VERSION = 1;

    /**
     * How old a completed final probe may be: the updater's loop sleeps a minute after its repairs, which may each
     * wait two minutes.
     */
    public const int FRESH_SECONDS = 15 * 60;

    /**
     * How far ahead of the journal's clock an observation may be.
     */
    public const int AHEAD_SECONDS = 30;

    private const string UTC_TIME = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d{1,6})?(Z|\+00:00)$/';

    private const string SAFE_NAME = '/^[A-Za-z0-9][A-Za-z0-9_.-]{0,62}$/';

    /**
     * @param  list<InstallationService>  $services
     */
    private function __construct(
        public readonly bool $isAvailable,
        public readonly string|null $observedAt,
        public readonly array $services,
    ) {}

    public static function unavailable(): self
    {
        return new self(false, null, []);
    }

    /**
     * The snapshot the bytes hold, checked whole against the journal's clock.
     *
     * @throws InvalidInstallationSnapshot
     */
    public static function decode(string $bytes, CarbonImmutable $now): self
    {
        self::assertSizeWithinLimit($bytes);

        $document = self::document($bytes);

        if ($document->version !== self::VERSION) {
            throw InvalidInstallationSnapshot::because('its version is not 1');
        }

        $observedAt = self::utcTime($document->observedAt, 'observedAt');

        self::assertFreshObservation($observedAt, $now);

        $services = self::servicesOf($document->services);

        return new self(true, $observedAt->toIso8601ZuluString(), array_values($services));
    }

    // ----------[ Answers ]----------

    /**
     * @return list<InstallationService>
     */
    public function services(): array
    {
        return $this->services;
    }

    /**
     * The services the supervisor gave up on.
     *
     * @return list<InstallationService>
     */
    public function givenUp(): array
    {
        $failed = array_filter($this->services, fn (InstallationService $service) => $service->isGivenUp());

        return array_values($failed);
    }

    /**
     * Whether the complete configuration still names the service; a name it lost was cancelled.
     */
    public function configures(string $name): bool
    {
        return $this->service($name) !== null;
    }

    public function service(string $name): InstallationService|null
    {
        foreach ($this->services as $service) {
            if ($this->hasServiceName($service, $name)) {
                return $service;
            }
        }

        return null;
    }

    // ----------[ Internals ]----------

    private static function document(string $bytes): InstallationSnapshot
    {
        try {
            return InstallationSnapshot::from(json_decode($bytes, true, 8, JSON_THROW_ON_ERROR));
        } catch (JsonException $notJson) {
            throw InvalidInstallationSnapshot::because('it is not JSON', $notJson);
        } catch (CannotCreateData|TypeError $unreadable) {
            throw InvalidInstallationSnapshot::because(
                'it does not hold a version, an observedAt time and its services',
                $unreadable,
            );
        }
    }

    /**
     * @return array<string, InstallationService>
     */
    private static function servicesOf(mixed $records): array
    {
        if (self::hasInvalidServiceList($records)) {
            throw InvalidInstallationSnapshot::because('its services are not a list');
        }

        $services = [];

        foreach ($records as $record) {
            $service = self::serviceOf($record);

            if (self::hasDuplicateService($services, $service)) {
                throw InvalidInstallationSnapshot::because("it names {$service->name} twice");
            }

            $services[$service->name] = $service;
        }

        return $services;
    }

    private static function serviceOf(mixed $record): InstallationService
    {
        if (! self::isRecordArray($record)) {
            throw InvalidInstallationSnapshot::because('a service row is not an object');
        }

        $name = $record['name'] ?? null;
        $type = InstallationServiceType::tryFrom(is_string($record['type'] ?? null) ? $record['type'] : '');

        if (self::hasInvalidServiceIdentity($name, $type)) {
            throw InvalidInstallationSnapshot::because('a service row has no safe name or type');
        }

        $failure = match ($record['state'] ?? null) {
            'healthy' => null,
            'failing' => self::failureOf($name, $record),
            default => throw InvalidInstallationSnapshot::because("{$name} has an unknown state"),
        };

        $role = is_string($record['role'] ?? null) ? $record['role'] : null;
        $health = is_string($record['health'] ?? null) ? $record['health'] : '';
        $startedAt = is_string($record['startedAt'] ?? null) ? $record['startedAt'] : null;
        $restarts = is_int($record['restarts'] ?? null) ? $record['restarts'] : 0;

        return InstallationService::from([
            'status' => compact('name', 'role', 'health', 'startedAt', 'restarts'),
            'type' => $type,
            'failure' => $failure,
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $record
     */
    private static function failureOf(string $name, array $record): InstallationFailure
    {
        $code = InstallationFaultCode::tryFrom(is_string($record['code'] ?? null) ? $record['code'] : '');
        $attempts = $record['attempts'] ?? null;
        $isExhausted = $record['exhausted'] ?? null;
        $detail = Option::fromArraysValue($record, 'detail')->getOrElse([]);
        $exitStatus = is_array($detail) ? ($detail['exitStatus'] ?? null) : false;

        if (self::hasInvalidFaultDetails($code, $attempts, $isExhausted)) {
            throw InvalidInstallationSnapshot::because("{$name} has a malformed failure");
        }

        if (self::hasInvalidExitStatus($exitStatus)) {
            throw InvalidInstallationSnapshot::because("{$name} has a malformed detail");
        }

        $since = self::utcTime($record['since'] ?? null, "{$name} since");

        return new InstallationFailure($code, $since->toIso8601ZuluString(), $attempts, $isExhausted, $exitStatus);
    }

    private static function utcTime(mixed $text, string $field): CarbonImmutable
    {
        if (self::hasInvalidUtcTime($text)) {
            throw InvalidInstallationSnapshot::because("{$field} is not a UTC time");
        }

        $clock = substr($text, 0, 19);
        $time = CarbonImmutable::createFromFormat('Y-m-d\TH:i:s', $clock, 'UTC');

        // A date such as the 31st of February would roll over; it is refused instead.
        if (self::hasUnrepresentableUtcTime($time, $clock)) {
            throw InvalidInstallationSnapshot::because("{$field} is not a valid time");
        }

        return $time;
    }

    private static function assertFreshObservation(CarbonImmutable $observedAt, CarbonImmutable $now): void
    {
        if ($observedAt->lt($now->subSeconds(self::FRESH_SECONDS))) {
            throw InvalidInstallationSnapshot::because('it is older than 15 minutes');
        }

        if ($observedAt->gt($now->addSeconds(self::AHEAD_SECONDS))) {
            throw InvalidInstallationSnapshot::because('it was observed ahead of the journal clock');
        }
    }

    private static function assertSizeWithinLimit(string $bytes): void
    {
        if (self::exceedsSnapshotSizeLimit($bytes)) {
            throw InvalidInstallationSnapshot::because('it is larger than 128 KiB');
        }
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $record */
    private static function isRecordArray(mixed $record): bool
    {
        return is_array($record);
    }

    private function hasServiceName(InstallationService $service, string $name): bool
    {
        return $service->name === $name;
    }

    /** @phpstan-assert-if-false =array<array-key, mixed> $records */
    private static function hasInvalidServiceList(mixed $records): bool
    {
        return ! is_array($records) || ! array_is_list($records);
    }

    /** @param  array<array-key, mixed>  $services */
    private static function hasDuplicateService(
        array $services,
        InstallationService $service,
    ): bool {
        return isset($services[$service->name]);
    }

    /**
     * @phpstan-assert-if-false =string $name
     * @phpstan-assert-if-false !=null $type
     */
    private static function hasInvalidServiceIdentity(
        mixed $name,
        InstallationServiceType|null $type = null,
    ): bool {
        return ! is_string($name) || preg_match(self::SAFE_NAME, $name) !== 1 || $type === null;
    }

    /**
     * @phpstan-assert-if-false !=null $code
     * @phpstan-assert-if-false =int $attempts
     * @phpstan-assert-if-false =bool $isExhausted
     */
    private static function hasInvalidFaultDetails(
        InstallationFaultCode|null $code,
        mixed $attempts,
        mixed $isExhausted,
    ): bool {
        return $code === null || ! is_int($attempts) || $attempts < 0 || ! is_bool($isExhausted);
    }

    /** @phpstan-assert-if-true !=null $status */
    private static function hasInvalidExitStatus(mixed $status): bool
    {
        return $status !== null && ! is_int($status);
    }

    /** @phpstan-assert-if-false =string $text */
    private static function hasInvalidUtcTime(mixed $text): bool
    {
        return ! is_string($text) || preg_match(self::UTC_TIME, $text) !== 1;
    }

    /** @phpstan-assert-if-false =\Carbon\CarbonImmutable $time */
    private static function hasUnrepresentableUtcTime(CarbonImmutable|null $time, string $clock): bool
    {
        return ! $time instanceof CarbonImmutable || $time->format('Y-m-d\TH:i:s') !== $clock;
    }

    private static function exceedsSnapshotSizeLimit(string $bytes): bool
    {
        return strlen($bytes) > self::BYTE_LIMIT;
    }
}
