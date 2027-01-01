<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use Domain\Core\Inboxes\Support\UploadSender;
use Domain\Core\Inboxes\Support\UploadSendLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UploadSender::class)]
final class UploadSenderTest extends EngineTestCase
{
    public function test_only_a_signed_address_is_known(): void
    {
        $values = [
            'inbox' => 'a',
            'actor' => 'b',
        ];
        $address = URL::temporarySignedRoute(UploadSendLink::ROUTE, now()->addMinutes(10), $values, absolute: false);
        $sender = $this->app->make(UploadSender::class);

        $this->assertTrue($sender->knows(new Request(), $address));
        $this->assertFalse($sender->knows(new Request(), '/uploads/send/a/b'));
    }
}
