<?php
// CLI: php tests/native_settings.php /path/to/official/10.7.5.zip
namespace think {
    class Lang { public function has($key) { return false; } }
    class Model
    {
        public static $config = '{}';
        public $id = 1;
        public function where(...$args) { return $this; }
        public function find() { return $this; }
        public function toArray() { return ['name' => 'EasyPayGateway', 'config' => self::$config]; }
        public function startTrans() {}
        public function lock($lock) { return $this; }
        public function value($field) { return self::$config; }
        public function save($data) { self::$config = $data['config']; }
        public function commit() {}
        public function rollback() {}
    }
}
namespace app\common\lib {
    class Plugin { public function getConfigFilePath() { return EASY_PAY_PLUGIN_PATH . '/config.php'; } }
}
namespace {
    use app\admin\model\PluginModel;
    use gateway\easy_pay_gateway\EasyPayGateway;
    use think\Model;
    use think\Validate;
    function get_plugin_class($name, $module) { return EasyPayGateway::class; }
    function get_admin_id() { return 1; }
    function request() { return (object) ['admin_name' => 'synthetic']; }
    function lang($key, $params = []) { return $key; }
    function active_log(...$args) {}
    function check(bool $ok, string $message): void { if (!$ok) throw new \RuntimeException($message); }

    $archive = $argv[1] ?? '';
    check(is_file($archive) && hash_file('sha256', $archive) === 'c7deb65bdc3a9cc3f016d1841b565c5b86e322ce21a974ab9fa61175580059c4', 'Pinned official V10 ZIP required');
    $zip = new \ZipArchive();
    check($zip->open($archive) === true, 'Cannot read official ZIP');
    foreach (['vendor/topthink/think-helper/src/helper/Str.php', 'vendor/topthink/framework/src/think/Validate.php', 'app/admin/model/PluginModel.php'] as $member) {
        $bytes = $zip->getFromName('10.7.5/' . $member);
        check(is_string($bytes) && substr($bytes, 0, 5) === '<?php', 'Missing native source ' . $member);
        eval(substr($bytes, 5));
    }
    $zip->close();
    Validate::maker(function (Validate $validate) { $validate->setLang(new \think\Lang()); });
    define('EASY_PAY_PLUGIN_PATH', __DIR__ . '/../plugins/gateway/easy_pay_gateway');
    require EASY_PAY_PLUGIN_PATH . '/EasyPayGateway.php';
    $native = new PluginModel();
    $params = ['module' => 'gateway', 'name' => 'EasyPayGateway'];
    $fixtureKey = bin2hex(random_bytes(12));
    $base = [
        'module_name' => '易支付', 'merchant_id' => '1001', 'merchant_key' => $fixtureKey,
        'submit_url' => 'https://203.0.113.10/submit.php', 'payment_type' => 'cashier',
        'callback_base_url' => 'https://203.0.113.11',
    ];
    $write = function (array $values) use ($native, $params) { return $native->settingPost($params + ['config' => $values]); };
    $saved = function () { return json_decode(Model::$config, true); };
    check($write($base)['status'] === 200, 'Valid initial save failed');
    check($saved()['merchant_key'] === $fixtureKey, 'Initial key was not saved');
    foreach ([
        ['merchant_id' => 'abc'], ['merchant_id' => '0'], ['merchant_key' => 'short'],
        ['submit_url' => 'http://cashier.example.com/submit.php'],
        ['submit_url' => 'https://cashier.example.com'],
        ['submit_url' => 'https://pay.example.com/submit.php'],
        ['submit_url' => 'https://cashier.example.com/submit.php'],
        ['submit_url' => 'https://a-.example.com/submit.php'],
        ['submit_url' => 'https://203.0.113.10:0/submit.php'],
        ['callback_base_url' => 'http://client.example.com'],
        ['callback_base_url' => 'https://client.example.com'],
        ['callback_base_url' => 'https://a-.example.com'],
        ['callback_base_url' => 'https://203.0.113.11:0'],
    ] as $bad) {
        $candidate = array_replace($base, $bad);
        $candidate['_plugin_config_error'] = 'yes';
        check($write($candidate)['status'] === 400, 'Invalid settings accepted: ' . implode(',', array_keys($bad)));
        check($saved()['merchant_key'] === $fixtureKey, 'Invalid settings changed stored key');
    }
    check($write(array_replace($base, ['merchant_key' => '']))['status'] === 200, 'Blank key retention failed');
    check($saved()['merchant_key'] === $fixtureKey, 'Blank key erased stored key');
    check($write(array_diff_key($base, ['merchant_key' => true]))['status'] === 200, 'Omitted key retention failed');
    check($saved()['merchant_key'] === $fixtureKey, 'Omitted key erased stored key');
    echo "PASS native settings rejection and key retention\n";
}
