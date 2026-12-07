<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use Carbon\CarbonImmutable;
use DateTimeImmutable;

final readonly class WaitContext
{
    public function __construct(
        private RoutinePayload $payload,
        private ActionDispatcher $actions,
        private int $version,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function subject(Await $await): array
    {
        $subject = $this->payload->freezeInput($await->subject, $this->version);

        return [
            'condition' => $await->condition,
            'subject' => $subject,
            'subject_type' => $await->subject::class,
            'subject_version' => $this->version,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function describe(
        string $name,
        array $input,
        DateTimeImmutable|null $dueAt = null,
        Await|null $await = null,
    ): WaitDefinition {
        $type = new RoutineType($name, 1);
        $description = new RequestDescription($type, $input);

        return new WaitDefinition($description, $dueAt, $await);
    }

    public function action(Action $action): RequestDescription
    {
        return $this->actions->describe($action);
    }

    public function deadline(int $seconds): CarbonImmutable
    {
        return CarbonImmutable::now()->addSeconds($seconds);
    }

    public function utc(DateTimeImmutable $at): string
    {
        return CarbonImmutable::instance($at)->utc()->format('Y-m-d\TH:i:s.u\Z');
    }
}
