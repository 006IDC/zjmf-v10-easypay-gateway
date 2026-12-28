<?php

namespace think\facade {
    final class Db
    {
        public static $rows = [];
        public static $race = false;

        public static function name($table)
        {
            if ($table !== 'gateway_easy_pay_gateway_intent') {
                throw new \RuntimeException('Unexpected table');
            }
            return new IntentQuery();
        }
    }

    final class IntentQuery
    {
        private $number;

        public function where($field, $value)
        {
            if ($field !== 'out_trade_no') {
                throw new \RuntimeException('Unexpected key');
            }
            $this->number = $value;
            return $this;
        }

        public function find()
        {
            return Db::$rows[$this->number] ?? null;
        }

        public function insert(array $row)
        {
            $number = $row['out_trade_no'];
            if (isset(Db::$rows[$number])) {
                throw new \RuntimeException('Duplicate order number');
            }
            Db::$rows[$number] = $row;
            if (Db::$race) {
                Db::$race = false;
                throw new \RuntimeException('Another request inserted first');
            }
        }
    }
}

namespace {
    require __DIR__ . '/../plugins/gateway/easy_pay_gateway/lib/Money.php';
    require __DIR__ . '/../plugins/gateway/easy_pay_gateway/service/EasyPayService.php';

    class IntentServiceProbe extends \gateway\easy_pay_gateway\service\EasyPayService
    {
        public function save(array $expected)
        {
            return $this->rememberIntent($expected);
        }
    }

    $service = new IntentServiceProbe([]);
    $first = [
        'out_trade_no' => '202612280000000001',
        'order_id' => 11,
        'expected_amount' => '1.00',
        'requested_type' => 'cashier',
        'merchant_id' => '1001',
    ];
    $second = array_replace($first, [
        'out_trade_no' => '202612280000000002',
        'order_id' => 12,
    ]);

    $service->save($first);
    $service->save($second);
    $service->save($first);
    if (count(\think\facade\Db::$rows) !== 2
        || array_key_exists('platform_trade_no', \think\facade\Db::$rows[$first['out_trade_no']])
        || array_key_exists('platform_trade_no', \think\facade\Db::$rows[$second['out_trade_no']])) {
        throw new \RuntimeException('Multiple unpaid intents must remain independent');
    }
    try {
        $service->save(array_replace($first, ['expected_amount' => '2.00']));
        throw new \RuntimeException('Conflicting snapshot accepted');
    } catch (\RuntimeException $e) {
        if ($e->getMessage() === 'Conflicting snapshot accepted') {
            throw $e;
        }
    }

    $raced = array_replace($first, ['out_trade_no' => '202612280000000003', 'order_id' => 13]);
    \think\facade\Db::$race = true;
    $service->save($raced);
    if (count(\think\facade\Db::$rows) !== 3) {
        throw new \RuntimeException('Matching concurrent insert rejected');
    }

    $entry = file_get_contents(__DIR__ . '/../plugins/gateway/easy_pay_gateway/EasyPayGateway.php');
    if (strpos($entry, "platform_trade_no` varchar(64) NOT NULL DEFAULT ''") === false
        || strpos($entry, 'UNIQUE KEY `uk_platform_trade_no_unique` (`platform_trade_no_unique`)') === false
        || strpos($entry, "NULLIF(`platform_trade_no`, '')") === false) {
        throw new \RuntimeException('Unpaid intents must allow multiple missing trade numbers');
    }
    echo "PASS unpaid intent, conflicting snapshot and insert race\n";
}
