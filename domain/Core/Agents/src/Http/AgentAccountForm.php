<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Collection;

/**
 * The form that puts an agent on another account, with the models and efforts of that account's program.
 */
final readonly class AgentAccountForm
{
    /**
     * The label of the action that opens the form, and the title of the form.
     */
    public const string LABEL = 'Change program';

    private const string ACCOUNT = 'account';

    /**
     * @param  Collection<int, Account>  $accounts
     */
    private function __construct(private Agent $agent, private Collection $accounts) {}

    /**
     * The form for the agent, filled with what it runs on now.
     */
    public static function of(Agent $agent): CreationFormData
    {
        $accounts = Account::query()->newestFirst()->get();
        $form = new self($agent, $accounts);
        $url = ReaderActionAddress::of(SwitchAgentAccountCommand::class, $agent->id);

        return CreationFormData::of('agents.account', self::LABEL, $form->fields(), self::LABEL, $url);
    }

    /**
     * The account, and the model and effort its program offers.
     *
     * @return list<CreationFieldData>
     */
    private function fields(): array
    {
        $models = $this->optionsOf(static fn (AccountProvider $provider): array => $provider->modelKeys());
        $efforts = $this->optionsOf(static fn (AccountProvider $provider): array => $provider->effortKeys());
        $model = (string) $this->agent->model->key();
        $effort = (string) $this->agent->effort->key();

        return [
            CreationFieldData::choice(self::ACCOUNT, 'Account', $this->accountOptions(), $this->agent->account_id),
            CreationFieldData::choice('model', 'Model', $models, $model, self::ACCOUNT),
            CreationFieldData::choice('effort', 'Effort', $efforts, $effort, self::ACCOUNT),
        ];
    }

    /**
     * Every account by its label and its program.
     *
     * @return list<CreationOptionData>
     */
    private function accountOptions(): array
    {
        $options = $this->accounts->map(static fn (Account $account): CreationOptionData => CreationOptionData::from([
            'value' => $account->id,
            'label' => "{$account->label} ({$account->provider->label()})",
        ]));

        return $options->values()->all();
    }

    /**
     * What the program of each account has, offered while that account is chosen.
     *
     * @param  callable(AccountProvider): list<string>  $keysOf
     * @return list<CreationOptionData>
     */
    private function optionsOf(callable $keysOf): array
    {
        $options = [];

        foreach ($this->accounts as $account) {
            foreach ($keysOf($account->provider) as $key) {
                $options[] = CreationOptionData::under($account->id, $key);
            }
        }

        return $options;
    }
}
