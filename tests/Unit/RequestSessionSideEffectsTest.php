<?php

declare(strict_types=1);

namespace WonderWp\Component\HttpFoundation\Tests\Unit;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use WonderWp\Component\HttpFoundation\Request;

/**
 * HTTPF-001/HTTPF-006: building the shared Request must not change PHP's
 * session settings for the whole site until a Session is actually used.
 */
final class RequestSessionSideEffectsTest extends TestCase
{
    protected function setUp(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $this->resetRequestSingleton();
    }

    protected function tearDown(): void
    {
        $this->resetRequestSingleton();
    }

    #[RunInSeparateProcess]
    public function testBuildingTheRequestDoesNotChangePhpSessionSettings(): void
    {
        ini_set('session.cache_limiter', 'nocache');
        ini_set('session.cache_expire', '180');
        ini_set('session.use_strict_mode', '0');

        $instance = Request::getInstance();

        $this->assertSame('nocache', ini_get('session.cache_limiter'));
        $this->assertSame('180', ini_get('session.cache_expire'));
        $this->assertSame('0', ini_get('session.use_strict_mode'));
        $this->assertSame(PHP_SESSION_NONE, session_status());
        $this->assertTrue($instance->hasSession());
    }

    #[RunInSeparateProcess]
    public function testGettingTheSessionKeepsPhpAntiCacheSettingAndAddsCookieFlags(): void
    {
        ini_set('session.cache_limiter', 'nocache');

        $instance = Request::getInstance();
        $instance->getSession();

        $this->assertSame('nocache', ini_get('session.cache_limiter'));
        $this->assertSame('1', ini_get('session.cookie_httponly'));
        $this->assertSame('Lax', ini_get('session.cookie_samesite'));
    }

    private function resetRequestSingleton(): void
    {
        $reflection = new \ReflectionClass(Request::class);
        $property = $reflection->getProperty('singletonInstance');
        $property->setValue(null, null);
    }
}
