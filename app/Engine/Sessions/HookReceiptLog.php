<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\HookReceipt;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\Exceptions\DriverRunRefused;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\ConnectionInterface;
use stdClass;

/**
 * Keeps the answer to each named hook call in the transaction that decided it, so a call sent again gets it. The lock on
 * the actor's stack makes two sendings of one call wait for each other.
 */
final readonly class HookReceiptLog
{
    /**
     * The table of the kept answers.
     */
    private const string TABLE = 'hook_receipts';

    /**
     * How long an answer is kept, in hours; the hook script gives up long before.
     */
    private const int KEPT_HOURS = 24;

    public function __construct(private ConnectionInterface $database, private Encrypter $encrypter) {}

    /**
     * What was kept of the call when it was answered; none for a call that was not answered yet. Refused when the name
     * was used for another call.
     *
     * @param  string  $runId
     * @param  HookRequest  $request
     * @return Option<HookReceipt>
     */
    public function receiptOf(string $runId, HookRequest $request): Option
    {
        $kept = $this->database->table(self::TABLE)
            ->where('run_id', $runId)
            ->where('request_key', $request->key)
            ->first();

        return Option::fromValue($kept)->map(function (stdClass $receipt) use ($request): HookReceipt {
            if (! hash_equals($receipt->digest, $request->digest)) {
                throw DriverRunRefused::hookNameInUse($request->key);
            }

            return new HookReceipt($receipt->id, $this->responseIn($receipt));
        });
    }

    /**
     * Keeps the answer the call got, under the id the journal gave the call.
     */
    public function keep(string $runId, HookRequest $request, HookReceipt $receipt): void
    {
        $response = $receipt->response;

        $this->database->table(self::TABLE)->insert([
            'id' => $receipt->hookId,
            'run_id' => $runId,
            'request_key' => $request->key,
            'digest' => $request->digest,
            'response' => $this->encrypter->encrypt([
                'decision' => $response->decision->value,
                'reason' => Option::plainValueOf($response->reason),
                'shellCommand' => Option::plainValueOf($response->shellCommand),
                'context' => Option::plainValueOf($response->context),
            ]),
            'created_at' => CarbonImmutable::now(),
        ]);
    }

    /**
     * Lets go of the answers no hook asks for any more.
     */
    public function deleteOld(): void
    {
        $oldest = CarbonImmutable::now()->subHours(self::KEPT_HOURS);

        $this->database->table(self::TABLE)->where('created_at', '<', $oldest)->delete();
    }

    /**
     * The answer the receipt holds.
     */
    private function responseIn(stdClass $receipt): HookResponse
    {
        $kept = $this->encrypter->decrypt($receipt->response);

        return new HookResponse(
            HookDecision::from($kept['decision']),
            Option::fromValue($kept['reason']),
            Option::fromValue($kept['shellCommand']),
            Option::fromValue($kept['context']),
            isRepeated: true,
        );
    }
}
