<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Data\HookResponseData;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\HookReceipt;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\Exceptions\DriverRunRefused;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Database\ConnectionInterface;
use stdClass;

/**
 * Keeps the answer to each named hook call in the transaction that decided it, so a call sent again gets it. The
 * table holds one receipt for a call, so of two sendings at once only one is decided.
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
    private const int KEPT_HOURS = 1;

    public function __construct(private ConnectionInterface $database, private StringEncrypter $encrypter) {}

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
        $this->database->table(self::TABLE)->insert([
            'id' => $receipt->hookId,
            'run_id' => $runId,
            'request_key' => $request->key,
            'digest' => $request->digest,
            'response' => $this->encrypter->encryptString(HookResponseData::of($receipt->response)->toJson()),
            'created_at' => CarbonImmutable::now(),
        ]);
    }

    /**
     * Lets go of the answers no hook needs any more.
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
        $stored = $this->encrypter->decryptString($receipt->response);

        return HookResponseData::from(json_decode($stored, true, flags: JSON_THROW_ON_ERROR))->asResponse(isRepeated: true);
    }
}
