<?php

declare(strict_types=1);

namespace Tests\Reads\Profiles;

use App\Accounts\Data\SignInReceiptInput;
use App\Accounts\Enums\SignInReceiptStatus;
use App\Http\Loaders\Profiles\SignInReceiptLoader;
use Illuminate\Validation\ValidationException;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A sign-in key the journal holds no receipt for reads as unknown, for a new sign-in and for a renewal alike; a key
 * that names neither a driver nor an account is refused.
 */
#[TestsRead(SignInReceiptLoader::class)]
final class SignInReceiptLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_key_with_no_receipt_reads_as_unknown(): void
    {
        $this->journal->owner()->account('Work');
        $loader = $this->app->make(SignInReceiptLoader::class);
        $account = $this->journal->accountCalled('Work')->id;

        $started = $loader(SignInReceiptInput::validateAndCreate(['key' => 'never-sent', 'driver' => 'claude-code']));
        $renewed = $loader(SignInReceiptInput::validateAndCreate(['key' => 'never-sent', 'account' => $account]));

        $this->assertSame([SignInReceiptStatus::Unknown, SignInReceiptStatus::Unknown], [$started->status, $renewed->status]);
        $this->assertNull($started->attemptId);
    }

    public function test_a_key_naming_neither_driver_nor_account_is_refused(): void
    {
        $unnamed = fn () => SignInReceiptInput::validateAndCreate(['key' => 'never-sent']);

        $this->assertThrows($unnamed, ValidationException::class);
    }
}
