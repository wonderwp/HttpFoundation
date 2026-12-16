<?php

namespace WonderWp\Component\HttpFoundation;

use Symfony\Component\HttpFoundation\Request as BaseRequest;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\NativeSessionStorage;
use WonderWp\Component\DependencyInjection\SingletonInterface;
use WonderWp\Component\DependencyInjection\SingletonTrait;

class Request extends BaseRequest implements SingletonInterface
{
    use SingletonTrait;

    /**
     * Build the single shared Request with one Session instance.
     * Previously getInstance() called createFromGlobals() on every access,
     * which broke ensureSession() and caused "headers already sent" fatals.
     */
    public static function buildInstance()
    {
        $instance = static::createFromGlobals();
        if (!$instance->hasSession()) {
            // Lazy: building the request runs on every page and must not change PHP's session
            // settings (cache limiter, save handler) for the whole site. The session is created
            // on the first getSession() only.
            $instance->setSessionFactory(static function (): Session {
                return new Session(new NativeSessionStorage([
                    // Keep PHP's anti-cache headers: Symfony's default '' relies on a listener WordPress does not have.
                    'cache_limiter'   => (string) ini_get('session.cache_limiter'),
                    'cache_expire'    => (int) ini_get('session.cache_expire'),
                    // HTTPF-006
                    'cookie_httponly' => true,
                    'cookie_samesite' => 'Lax',
                    'cookie_secure'   => function_exists('is_ssl') && is_ssl(),
                ]));
            });
        }

        return $instance;
    }
}
