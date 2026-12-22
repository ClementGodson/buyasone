<?php

namespace App\Http;

class EscrowPaySignature
{
    public function verify(string $header, string $rawBody, string $secret, ?string $previousSecret, ?int $rotatedAt, int $now): bool
    {
        if (! preg_match('/\At=([0-9]{1,12}),v1=([a-fA-F0-9]{64})\z/D', $header, $matches)) {
            return false;
        }

        $timestamp = (int) $matches[1];
        if (abs($now - $timestamp) > 300) {
            return false;
        }

        $secrets = [$secret];
        if ($previousSecret !== null && $rotatedAt !== null && $now >= $rotatedAt && $now < $rotatedAt + 86400) {
            $secrets[] = $previousSecret;
        }

        foreach ($secrets as $candidate) {
            if (! str_starts_with($candidate, 'whsec_') || strlen($candidate) <= 6) {
                continue;
            }

            $expected = hash_hmac('sha256', $matches[1].'.'.$rawBody, $candidate);
            if (hash_equals($expected, strtolower($matches[2]))) {
                return true;
            }
        }

        return false;
    }
}
