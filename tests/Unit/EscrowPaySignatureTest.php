<?php

namespace Tests\Unit;

use App\Http\EscrowPaySignature;
use PHPUnit\Framework\TestCase;

class EscrowPaySignatureTest extends TestCase
{
    public function test_signatures_use_exact_raw_body_and_full_secret(): void
    {
        $verifier = new EscrowPaySignature;
        $body = '{"id":"WHEV_1", "type":"transaction.funded"}';
        $signature = hash_hmac('sha256', '1000.'.$body, 'whsec_example');
        $header = 't=1000,v1='.$signature;

        $this->assertTrue($verifier->verify($header, $body, 'whsec_example', null, null, 1300));
        $this->assertFalse($verifier->verify($header, str_replace(', ', ',', $body), 'whsec_example', null, null, 1000));
        $this->assertFalse($verifier->verify($header, $body, 'example', null, null, 1000));
        $this->assertFalse($verifier->verify($header, $body, 'whsec_example', null, null, 1301));
        $this->assertFalse($verifier->verify($header, $body, 'whsec_example', null, null, 699));
        $this->assertFalse($verifier->verify('t=1000,v1='.str_repeat('0', 64), $body, 'whsec_example', null, null, 1000));
        $this->assertFalse($verifier->verify($header.',t=1000', $body, 'whsec_example', null, null, 1000));
    }

    public function test_previous_secret_is_accepted_only_during_rotation_overlap(): void
    {
        $verifier = new EscrowPaySignature;
        $body = '{}';
        $header = 't=100000,v1='.hash_hmac('sha256', '100000.'.$body, 'whsec_previous');

        $this->assertTrue($verifier->verify($header, $body, 'whsec_current', 'whsec_previous', 13601, 100000));
        $this->assertFalse($verifier->verify($header, $body, 'whsec_current', 'whsec_previous', 13600, 100000));
        $this->assertFalse($verifier->verify($header, $body, 'whsec_current', 'whsec_previous', 100001, 100000));
        $this->assertFalse($verifier->verify($header, $body, 'whsec_current', 'whsec_previous', null, 100000));
    }
}
