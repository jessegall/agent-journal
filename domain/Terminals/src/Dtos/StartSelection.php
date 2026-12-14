<?php

declare(strict_types=1);

namespace Domain\Terminals\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Core\Agents\Models\Agent;

/**
 * What a new chat in a folder starts with as the journal command last showed it: the program, the account, the model
 * and the effort by their keys, each empty when none was chosen yet.
 */
final class StartSelection extends JournalDto
{
    public function __construct(
        public readonly string $program,
        public readonly string $account,
        public readonly string $model,
        public readonly string $effort,
    ) {}

    /**
     * What the agent runs on: the program of its account, its account, its model and its effort.
     */
    public static function ofAgent(Agent $agent, AccountProvider $provider): self
    {
        return self::from([
            'program' => $provider->key(),
            'account' => $agent->account_id,
            'model' => $agent->model->key(),
            'effort' => $agent->effort->key(),
        ]);
    }

    /**
     * Each choice by its name.
     *
     * @return array{program: string, account: string, model: string, effort: string}
     */
    public function values(): array
    {
        return [
            'program' => $this->program,
            'account' => $this->account,
            'model' => $this->model,
            'effort' => $this->effort,
        ];
    }

    /**
     * The choices with one of them changed by its name.
     */
    public function with(string $name, string $value): self
    {
        return self::from([...$this->values(), $name => $value]);
    }
}
