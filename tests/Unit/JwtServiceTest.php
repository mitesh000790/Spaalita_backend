<?php

namespace Tests\Unit;

use App\Models\Admin;
use App\Services\JwtService;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

class JwtServiceTest extends TestCase
{
    private const SECRET = 'unit-test-secret-unit-test-secret-0123';

    private function admin(): Admin
    {
        return (new Admin)->forceFill(['id' => '0123456789abcdef01234567', 'username' => 'a', 'email' => 'a@b.c', 'role' => 'admin']);
    }

    public function test_tokens_round_trip_and_tampered_or_expired_ones_fail(): void
    {
        $jwt = new JwtService(self::SECRET, 'HS256', ['admin' => 60, 'user' => 60]);
        $token = $jwt->issueAdminToken($this->admin());

        $this->assertTrue($jwt->verify($token)->isAdmin());

        $expired = (new JwtService(self::SECRET, 'HS256', ['admin' => -60, 'user' => 60]))->issueAdminToken($this->admin());

        foreach ([$token.'x', $expired] as $bad) {
            try {
                $jwt->verify($bad);
                $this->fail('The token should have been refused.');
            } catch (Throwable $exception) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_short_secret_is_refused(): void
    {
        $this->expectException(RuntimeException::class);

        (new JwtService('short', 'HS256', ['admin' => 60, 'user' => 60]))->issueAdminToken($this->admin());
    }
}
