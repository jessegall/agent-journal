<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Container\Container;
use Illuminate\Support\Collection;

/**
 * The form that puts an agent on another account, with the models and efforts of that account's driver.
 */
final readonly class AgentAccountForm
{
    /**
     * The account.
     */
    private const string ACCOUNT = 'account';

    /**
     * @param  Agent  $agent
     * @param  Collection<int, Account>  $accounts
     */
    private function __construct(private Agent $agent, private Collection $accounts) {}

    /**
     * The form for the agent, filled with what it runs on now and offering the accounts its driver can move to; none when
     * its driver can move to no account, such as a driver on the user's machine.
     *
     * @param  Agent  $agent
     * @return Option<CreationFormData>
     */
    public static function of(Agent $agent): Option
    {
        $viewerId = Container::getInstance()->make(CurrentActor::class)->actor()->actorId();

        $accounts = Account::query()->held()->newestFirst()->get()
            ->filter(static fn (Account $account): bool => $account->id === $agent->account_id
                || $account->isAllowedFor(
                    $viewerId,
                ))
            ->filter(self::canMoveTo($agent, ?))
            ->values();

        if ($accounts->isEmpty()) {
            return None::create();
        }

        $form = new self($agent, $accounts);
        $url = ReaderActionAddress::of(SwitchAgentAccountCommand::class, $agent->id);
        $label = __('agents.account_form.label');

        $dialog = DialogReferenceData::to(SwitchAgentAccountCommand::class);

        return new Some(CreationFormData::of($dialog, $label, $form->fields(), $label, $url));
    }

    /**
     * The account, and the model and effort its driver offers.
     *
     * @return list<CreationFieldData>
     */
    private function fields(): array
    {
        $models = $this->optionsOf(static fn (AccountProvider $provider): array => $provider->models());
        $efforts = $this->optionsOf(static fn (AccountProvider $provider): array => $provider->efforts());
        $model = (string) $this->agent->model->key();
        $effort = (string) $this->agent->effort->key();

        return [
            CreationFieldData::choice(
                self::ACCOUNT,
                __('agents.account_form.fields.label.account'),
                $this->accountOptions(),
                Option::fromValue($this->agent->account_id),
            ),
            CreationFieldData::choice(
                'model',
                __('agents.account_form.fields.label.model'),
                $models,
                Option::fromValue($model),
                new Some(self::ACCOUNT),
            ),
            CreationFieldData::choice(
                'effort',
                __('agents.account_form.fields.label.effort'),
                $efforts,
                Option::fromValue($effort),
                new Some(self::ACCOUNT),
            ),
        ];
    }

    /**
     * Every account by its label and its driver.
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
     * What the driver of each account has, offered while that account is chosen.
     *
     * @param  callable(AccountProvider): list<DriverModel|DriverEffort>  $choicesOf
     * @return list<CreationOptionData>
     */
    private function optionsOf(callable $choicesOf): array
    {
        $options = [];

        foreach ($this->accounts as $account) {
            foreach ($choicesOf($account->provider) as $choice) {
                $options[] = CreationOptionData::under($account->id, $choice->key(), $choice->label());
            }
        }

        return $options;
    }

    /**
     * Whether the agent's driver can work on the account.
     */
    private static function canMoveTo(Agent $agent, Account $account): bool
    {
        return $agent->driver::driverOn($account->asResource())->isDefined();
    }
}
