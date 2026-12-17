<?php

declare(strict_types=1);

namespace WonderWp\Component\HttpFoundation\Tests\Unit {

    use PHPUnit\Framework\Attributes\RunInSeparateProcess;
    use PHPUnit\Framework\TestCase;
    use WonderWp\Component\HttpFoundation\Request;

    /**
     * HTTPF-002: the shared Request must always give back values exactly as the
     * client sent them, whatever the moment it is first built relative to
     * WordPress's wp_magic_quotes().
     */
    final class RequestSlashesTest extends TestCase
    {
        /** @var int */
        public static $didActionReturn = 0;
        /** @var bool */
        public static $doingActionReturn = false;

        protected function setUp(): void
        {
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_SERVER['REQUEST_URI'] = '/';
            $_SERVER['SCRIPT_NAME'] = '/index.php';
            $_SERVER['HTTP_X_PROBE'] = "header\\'value";
            $this->resetRequestSingleton();
        }

        protected function tearDown(): void
        {
            $this->resetRequestSingleton();
            unset($_POST['t'], $_GET['q'], $_COOKIE['c'], $_SERVER['HTTP_X_PROBE']);
        }

        #[RunInSeparateProcess]
        public function testValuesAreUnslashedBeforeWpMagicQuotesHasRun(): void
        {
            self::$didActionReturn = 0;
            self::$doingActionReturn = false;

            $_POST['t'] = "O'Brien";
            $_GET['q'] = "O'Brien";
            $_COOKIE['c'] = "O'Brien";

            $instance = Request::getInstance();

            $this->assertSame("O'Brien", $instance->request->get('t'));
            $this->assertSame("O'Brien", $instance->query->get('q'));
            $this->assertSame("O'Brien", $instance->cookies->get('c'));
        }

        #[RunInSeparateProcess]
        public function testValuesAreUnslashedAfterWpMagicQuotesHasRun(): void
        {
            self::$didActionReturn = 1;
            self::$doingActionReturn = false;

            $_POST['t'] = "O\\'Brien";
            $_GET['q'] = "O\\'Brien";
            $_COOKIE['c'] = "O\\'Brien";

            $instance = Request::getInstance();

            $this->assertSame("O'Brien", $instance->request->get('t'));
            $this->assertSame("O'Brien", $instance->query->get('q'));
            $this->assertSame("O'Brien", $instance->cookies->get('c'));
            $this->assertSame("header'value", $instance->headers->get('x-probe'));
        }

        #[RunInSeparateProcess]
        public function testValuesAreLeftAloneWhilePluginsLoadedIsStillRunning(): void
        {
            self::$didActionReturn = 1;
            self::$doingActionReturn = true;

            $_POST['t'] = "O\\'Brien";

            $instance = Request::getInstance();

            $this->assertSame("O\\'Brien", $instance->request->get('t'));
        }

        public function testUnslashGlobalsRebuildsHeadersFromTheUnslashedServerBag(): void
        {
            $instance = Request::create('/', 'GET');
            $instance->query->replace(['q' => "O\\'Brien"]);
            $instance->cookies->replace(['c' => "O\\'Brien"]);
            $instance->server->set('HTTP_X_PROBE', "header\\'value");

            $this->callUnslashGlobals($instance);

            $this->assertSame("O'Brien", $instance->query->get('q'));
            $this->assertSame("O'Brien", $instance->cookies->get('c'));
            $this->assertSame("header'value", $instance->headers->get('x-probe'));
        }

        public function testUnslashGlobalsLeavesTheBodyBagAloneForBodylessMethods(): void
        {
            $instance = Request::create('/', 'PUT');
            $instance->request->replace(['t' => "O\\'Brien"]);

            $this->callUnslashGlobals($instance);

            // PUT: Symfony parsed php://input itself, so that body was never slashed.
            $this->assertSame("O\\'Brien", $instance->request->get('t'));
        }

        public function testUnslashGlobalsUnslashesTheBodyBagForOtherMethods(): void
        {
            $instance = Request::create('/', 'POST');
            $instance->request->replace(['t' => "O\\'Brien"]);

            $this->callUnslashGlobals($instance);

            $this->assertSame("O'Brien", $instance->request->get('t'));
        }

        private function callUnslashGlobals($instance): void
        {
            $reflection = new \ReflectionClass(Request::class);
            $method = $reflection->getMethod('unslashGlobals');
            $method->setAccessible(true);
            $method->invoke(null, $instance);
        }

        private function resetRequestSingleton(): void
        {
            $reflection = new \ReflectionClass(Request::class);
            $property = $reflection->getProperty('singletonInstance');
            $property->setValue(null, null);
        }
    }
}

namespace {

    use WonderWp\Component\HttpFoundation\Tests\Unit\RequestSlashesTest;

    if (!function_exists('did_action')) {
        function did_action(string $hook): int
        {
            return $hook === 'plugins_loaded' ? (int) RequestSlashesTest::$didActionReturn : 0;
        }
    }

    if (!function_exists('doing_action')) {
        function doing_action(string $hook): bool
        {
            return $hook === 'plugins_loaded' && RequestSlashesTest::$doingActionReturn;
        }
    }

    if (!function_exists('wp_unslash')) {
        function wp_unslash($value)
        {
            return is_array($value) ? array_map('wp_unslash', $value) : stripslashes((string) $value);
        }
    }
}
