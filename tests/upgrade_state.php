<?php
// Exercise the real metadata, form rules and upgrade using synthetic V10 records.
namespace app\common\lib { class Plugin {} }
namespace think\facade {
    final class Db
    {
        public static $legacy = false;
        public static $generated = false;
        public static $nullable = false;
        public static $steps = [];
        public static $interruptAfterIndex = false;

        public static function execute($sql, $params = [])
        {
            if (strpos($sql, 'easy_pay') === false) {
                throw new \RuntimeException('Unexpected upgrade SQL');
            }
            if (preg_match('/^CREATE TABLE IF NOT EXISTS\b/i', ltrim($sql))) {
                if (!self::$legacy) self::$generated = true;
                self::$steps[] = 'create';
            } elseif (preg_match('/^ALTER TABLE\b/i', ltrim($sql)) && strpos($sql, 'DROP INDEX') !== false) {
                if (!self::$legacy || self::$generated) throw new \RuntimeException('Unexpected index migration');
                self::$generated = true;
                self::$steps[] = 'index';
                if (self::$interruptAfterIndex) {
                    self::$interruptAfterIndex = false;
                    throw new \RuntimeException('Synthetic interruption after committed DDL');
                }
            } elseif (preg_match('/^UPDATE\b/i', ltrim($sql))) {
                if (!self::$generated || !self::$nullable) throw new \RuntimeException('Unsafe null replacement');
                self::$steps[] = 'nulls';
            } elseif (preg_match('/^ALTER TABLE\b/i', ltrim($sql)) && strpos($sql, 'MODIFY COLUMN') !== false) {
                if (!self::$generated || !self::$nullable) throw new \RuntimeException('Unsafe column migration');
                self::$nullable = false;
                self::$steps[] = 'required';
            } else {
                throw new \RuntimeException('Unexpected upgrade SQL');
            }
        }

        public static function query($sql)
        {
            if (strpos($sql, 'easy_pay') === false) throw new \RuntimeException('Unexpected table');
            if (strpos($sql, 'SHOW COLUMNS FROM') === 0) {
                $rows = [['Field' => 'platform_trade_no', 'Null' => self::$nullable ? 'YES' : 'NO']];
                if (self::$generated) $rows[] = ['Field' => 'platform_trade_no_unique', 'Null' => 'YES'];
                return $rows;
            }
            if (strpos($sql, 'SHOW INDEX FROM') === 0) {
                return [['Key_name' => 'uk_platform_trade_no', 'Non_unique' => 0]];
            }
            throw new \RuntimeException('Unexpected schema query');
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
    use think\facade\Db;
    function config($key) { return 'test_'; }
    require __DIR__ . '/../plugins/gateway/easy_pay_gateway/EasyPayGateway.php';

    $plugin = new \gateway\easy_pay_gateway\EasyPayGateway();
    Db::$legacy = true;
    Db::$nullable = true;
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
    if (Db::$steps !== array_merge(['create', 'index', 'nulls', 'required'], array_fill(0, 7, 'create'))) {
        throw new RuntimeException('Legacy migration did not complete exactly once');
    }
    Db::$generated = false;
    Db::$nullable = true;
    Db::$steps = [];
    Db::$interruptAfterIndex = true;
    try {
        $plugin->upgrade();
        throw new RuntimeException('Interrupted migration appeared successful');
    } catch (RuntimeException $e) {
        if ($e->getMessage() !== 'Synthetic interruption after committed DDL') throw $e;
    }
    if ($plugin->upgrade() !== true || Db::$nullable || !Db::$generated
        || Db::$steps !== ['create', 'index', 'create', 'nulls', 'required']) {
        throw new RuntimeException('Interrupted migration did not resume safely');
    }
    echo "PASS gateway upgrade, custom settings and write-only key\n";
}
