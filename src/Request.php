<?php

namespace WonderWp\Component\HttpFoundation;

use Symfony\Component\HttpFoundation\Request as BaseRequest;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\NativeSessionStorage;
use WonderWp\Component\DependencyInjection\SingletonInterface;
use WonderWp\Component\DependencyInjection\SingletonTrait;

/**
 * The shared HTTP request (Symfony's Request), built once per PHP request.
 *
 * Trust contract:
 * - every value is raw, exactly as sent by the client: sanitize on input, escape on output;
 * - prefer ->query / ->request / ->cookies over get() (deprecated in Symfony 7.4: it can return arrays
 *   and lets a URL parameter override a POST field);
 * - scalar getters throw BadRequestException on malformed input (array instead of string, "abc" for getInt());
 * - getMethod() honours the X-HTTP-Method-Override header on POST requests;
 * - getHost(), getUri() and getClientIp() come from the client (no trusted hosts or proxies are configured):
 *   build URLs with home_url(), not from the request.
 */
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

        if (static::globalsSlashedByWordPress()) {
            static::unslashGlobals($instance);
        }

        if (!$instance->hasSession()) {
            // Lazy: building the request runs on every page and must not change PHP's session
            // settings (cache limiter, save handler) for the whole site. The session is created
            // on the first getSession() only.
            $instance->setSessionFactory(static function (): Session {
                return new Session(new NativeSessionStorage(static::sessionStorageOptions()));
            });
        }

        return $instance;
    }

    /**
     * wp_magic_quotes() runs right after do_action('plugins_loaded') (wp-settings.php).
     * During plugins_loaded callbacks, did_action() already returns 1 but the globals are not slashed yet.
     */
    protected static function globalsSlashedByWordPress(): bool
    {
        return \function_exists('did_action') && \function_exists('doing_action')
            && did_action('plugins_loaded') > 0 && !doing_action('plugins_loaded');
    }

    /**
     * wp_magic_quotes() has run: give back the values exactly as the client sent them,
     * whatever the moment the shared request is first built.
     */
    protected static function unslashGlobals(BaseRequest $instance): void
    {
        $instance->query->replace(wp_unslash($instance->query->all()));
        $instance->cookies->replace(wp_unslash($instance->cookies->all()));
        $instance->server->replace(wp_unslash($instance->server->all()));
        $instance->headers->replace($instance->server->getHeaders());
        if (!\in_array($instance->server->get('REQUEST_METHOD'), ['PUT', 'DELETE', 'PATCH', 'QUERY'], true)) {
            // For these methods Symfony parsed php://input itself: that body was never slashed.
            $instance->request->replace(wp_unslash($instance->request->all()));
        }
    }

    /**
     * HTTPF-006: harden the session cookie, and keep PHP's anti-cache headers
     * (Symfony's own default of '' relies on a listener WordPress does not have).
     */
    protected static function sessionStorageOptions(): array
    {
        return [
            'cache_limiter'   => (string) ini_get('session.cache_limiter'),
            'cache_expire'    => (int) ini_get('session.cache_expire'),
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure'   => function_exists('is_ssl') && is_ssl(),
        ];
    }
}
