<?php

namespace Tests\Feature;

use Tests\TestCase;

class MailConfigurationTest extends TestCase
{
    public function test_failover_mailer_uses_sendmail_as_fallback(): void
    {
        $this->assertSame('failover', config('mail.mailers.failover.transport'));
        $this->assertSame(['smtp', 'sendmail'], config('mail.mailers.failover.mailers'));
    }
}
