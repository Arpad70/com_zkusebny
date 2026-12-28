<?php
/** Isolated regression tests; no gateway requests or database writes. */
namespace Joomla\CMS\User { class User { public string $email = 'test@example.com'; public string $name = 'Test User'; } }
namespace Joomla\CMS\Uri { class Uri { public static function root() { return 'https://example.com/'; } } }
namespace Joomla\Database { class ParameterType { const INTEGER = 'int'; } }
namespace Joomla\CMS\Log {
    class Log {
        const ALL = 65535, ERROR = 1;
        public static array $messages = [];
        public static function addLogger(...$args) {}
        public static function add($message, ...$args) { self::$messages[] = $message; }
    }
}
namespace Joomla\CMS\Http {
    class HttpFactory {
        public static array $requests = [], $responses = [];
        public static function getHttp() { return new self(); }
        public function post($url, $body, $headers, $timeout) { return $this->send('POST', $url, json_decode($body, true)); }
        public function get($url, $headers, $timeout) { return $this->send('GET', $url, null); }
        private function send($method, $url, $body) {
            self::$requests[] = [$method, $url, $body];
            $next = array_shift(self::$responses);
            if ($next instanceof \Throwable) { throw $next; }
            if ($next === null) { throw new \LogicException('Unexpected HTTP request'); }
            return new class($next) {
                public function __construct(private array $data) {}
                public function getStatusCode() { return $this->data[0]; }
                public function getBody() { return is_array($this->data[1]) ? json_encode($this->data[1]) : $this->data[1]; }
            };
        }
    }
}
namespace Zkusebny\Component\Zkusebny\Administrator\Helper {
    class ZkusebnyHelper {
        public static array $config = ['comgate_merchant' => 'merchant', 'comgate_secret' => 'secret'];
        public static int $writes = 0;
        public static function config($key, $default = '') { return self::$config[$key] ?? $default; }
        public static function db() { return new class {
            public function quoteName($name) { return $name; }
            public function execute() { ZkusebnyHelper::$writes++; }
            public function __call($method, $args) { return $this; }
        }; }
    }
    class AccessHelper { public static array $paid = []; public static function markPaid($id, $transId = null) { self::$paid[] = $id; } }
}
namespace {
    define('_JEXEC', 1);
    require __DIR__ . '/../administrator/src/Helper/ComgateHelper.php';
    use Joomla\CMS\Http\HttpFactory as Http;
    use Joomla\CMS\Log\Log;
    use Zkusebny\Component\Zkusebny\Administrator\Helper\ComgateHelper as Gateway;
    use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper as Config;
    use Zkusebny\Component\Zkusebny\Administrator\Helper\AccessHelper;
    function check($condition, $message) { if (!$condition) { throw new \RuntimeException($message); } }
    function fails(callable $fn) { try { $fn(); } catch (\RuntimeException $e) { return; } throw new \LogicException('Expected failure'); }
    $reservation = (object) ['id' => 42, 'price' => 120.50, 'payment_status' => 0];
    $user = new Joomla\CMS\User\User();
    $success = [200, ['code' => 0, 'transId' => 'TEST-123', 'redirect' => 'https://payments.comgate.cz/test']];
    foreach ([5 => '30m', 30 => '30m', 60 => '60m', 20000 => '10080m'] as $minutes => $expected) {
        Config::$config['payment_timeout_minutes'] = (string) $minutes;
        Http::$responses = [$success];
        check(Gateway::startPayment($reservation, $user) === $success[1]['redirect'], 'Create redirect');
        $payload = end(Http::$requests)[2];
        check($payload['expirationTime'] === $expected, 'Supported expiration range');
        check($payload['price'] === 12050 && $payload['test'] === true, 'Price and test flag');
    }
    $existing = clone $reservation;
    $existing->payment_trans_id = 'TEST-123';
    $existing->payment_redirect = $success[1]['redirect'];
    $count = count(Http::$requests);
    Http::$responses = [[200, ['code' => 0, 'status' => 'PENDING']]];
    check(Gateway::startPayment($existing, $user) === $existing->payment_redirect, 'Retry pending payment');
    check(count(Http::$requests) === $count + 1 && end(Http::$requests)[0] === 'GET', 'No duplicate create');
    Http::$responses = [[200, ['code' => 0, 'status' => 'CANCELLED']], $success];
    check(Gateway::startPayment($existing, $user) === $existing->payment_redirect, 'Retry cancelled payment');
    Http::$responses = [[200, ['code' => 0, 'status' => 'PAID']]];
    check(Gateway::startPayment($existing, $user) === null && AccessHelper::$paid === [42], 'Paid payment');
    foreach ([[200, ['code' => 1400, 'message' => 'secret test@example.com']], [403, ['code' => 0]], [502, '<html>secret</html>'], [200, ['code' => 0]], new \RuntimeException('Authorization: secret')] as $failure) {
        $writes = Config::$writes;
        Http::$responses = [$failure];
        fails(fn() => Gateway::startPayment($reservation, $user));
        check(Config::$writes === $writes, 'Failed payment must not be stored');
    }
    Config::$config['comgate_secret'] = '';
    fails(fn() => Gateway::startPayment($reservation, $user));
    $logs = implode("\n", Log::$messages);
    check(str_contains($logs, 'code=1400') && str_contains($logs, 'HTTP=403'), 'Actionable diagnostic codes');
    check(!str_contains($logs, 'secret') && !str_contains($logs, 'test@example.com'), 'No secrets or personal data in logs');
    check(AccessHelper::$paid === [42], 'Failures do not mark payments as paid');
    echo "Comgate regression tests passed\n";
}
