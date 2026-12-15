<?php
// Exercise the real metadata, form rules and upgrade using synthetic V10 records.
namespace app\common\lib { class Plugin {} }
namespace think\facade {
    final class Db
    {
        public static function execute($sql, $params = [])
        {
            if (!preg_match('/^CREATE TABLE IF NOT EXISTS\b/i', ltrim($sql))
                || strpos($sql, 'easy_pay') === false) {
                throw new \RuntimeException('Unexpected upgrade SQL');
            }
        }
    }
}
namespace app\admin\model {
    final class PluginModel
    {
        public static $registry;
        public function where(...$args) { throw new \RuntimeException('Form must use the row already read by V10'); }
    }
}
namespace {
    use app\admin\model\PluginModel;
    function config($key) { return 'test_'; }
    require __DIR__ . '/../plugins/gateway/easy_pay_gateway/EasyPayGateway.php';

    $plugin = new \gateway\easy_pay_gateway\EasyPayGateway();
    $oldLinks = ['help_url' => 'https://pay.example.com/docs/easypay-v1',
        'author_url' => 'https://example.com', 'url' => 'https://example.com'];
    foreach ($oldLinks as $field => $example) {
        if (($plugin->info[$field] ?? '') === $example) {
            throw new RuntimeException('New installation still advertises a placeholder link');
        }
    }
    foreach ([0, 1] as $enabled) {
        $base = ['id' => 7, 'module' => 'gateway', 'name' => 'EasyPayGateway', 'version' => '1.0.3',
            'status' => $enabled];
        foreach ([false, true] as $configured) {
            $config = ['custom' => 'site-specific', 'merchant_key' => $configured ? 'fixture-only' : '',
                'submit_url' => $configured ? 'https://provider.example.com/pay' : 'https://pay.example.com/submit.php'];
            $links = $configured ? array_fill_keys(array_keys($oldLinks), 'https://provider.example.com') : $oldLinks;
            PluginModel::$registry = $base + $links + ['config' => json_encode($config)];
            $expected = $base + $links + ['config' => json_encode($config)];
            for ($pass = 0; $pass < 2; $pass++) {
                if ($plugin->upgrade() !== true || PluginModel::$registry !== $expected) {
                    throw new RuntimeException('Upgrade must not rewrite links or site settings');
                }
                $form = (static function (array $plugin) {
                    return require __DIR__ . '/../plugins/gateway/easy_pay_gateway/config.php';
                })(PluginModel::$registry);
                $field = $form['merchant_key'];
                if (empty($field['write_only']) || $field['value'] !== ''
                    || !empty($field['rule']['require']) === $configured) {
                    throw new RuntimeException('Require the key on initial setup and preserve it on later edits');
                }
            }
        }
    }
    echo "PASS gateway upgrade, custom settings and write-only key\n";
}
