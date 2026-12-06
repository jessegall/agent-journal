<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class ActionDefinition
{
    /**
     * @param  class-string  $input
     * @param  class-string<PayloadCodec>  $codec
     * @param  class-string  $handler
     * @param  list<string>  $output
     */
    public function __construct(
        public RoutineType $type,
        public string $input,
        public string $codec,
        public string $handler,
        public array $output,
        public bool $usesIdentity,
    ) {}
}
