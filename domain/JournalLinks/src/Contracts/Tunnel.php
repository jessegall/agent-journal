<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Contracts;

use App\Engine\Options\Option;
use App\Engine\SignIns\Contracts\OutsideService;
use App\Engine\SignIns\Dto\SignIn;
use App\Enums\Icon;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Dto\TunnelRequest;
use SensitiveParameter;

/**
 * A service that leads an address on the internet to this journal, with a program that keeps the way open.
 */
interface Tunnel extends OutsideService
{
    /**
     * What it is recognised by.
     */
    public function icon(): Icon;

    /**
     * What it takes to have an address there, in a few words.
     */
    public function line(): string;

    /**
     * The command that opens the tunnel. It never holds the key, as every program on the machine can read it.
     *
     * @param  TunnelRequest  $request
     * @return list<string>
     */
    public function command(TunnelRequest $request): array;

    /**
     * What the program gets in its environment, the key included.
     *
     * @param  SignIn  $signIn
     * @return array<string, string>
     */
    public function environment(#[SensitiveParameter] SignIn $signIn): array;

    /**
     * What a line it printed says of the tunnel; none for a line that says nothing of it.
     *
     * @param  string  $line
     * @return Option<TunnelReading>
     */
    public function read(#[SensitiveParameter] string $line): Option;
}
