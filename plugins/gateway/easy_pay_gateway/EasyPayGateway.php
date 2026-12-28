<?php

namespace gateway\easy_pay_gateway;

use app\common\lib\Plugin;
use gateway\easy_pay_gateway\service\EasyPayService;
use think\facade\Db;

/**
 * 通用易支付 V1 聚合网关。
 */
class EasyPayGateway extends Plugin
{
    public $info = [
        'name'        => 'EasyPayGateway',
        'title'       => '易支付聚合网关',
        'description' => '通用易支付 V1 页面跳转支付网关，支持聚合收银台和常见固定支付通道。',
        'author'      => 'Community',
        'version'     => '1.0.1',
    ];

    // 18 位纯数字临时订单号，兼容易支付 v1 的商户订单号字段。
    public $orderRule = 2;

    public function install()
    {
        $this->migrate();
        return true;
    }

    public function upgrade()
    {
        return $this->install();
    }

    public function uninstall()
    {
        // 支付意图属于财务核对证据，卸载时默认保留。
        return true;
    }

    public function EasyPayGatewayHandle($param)
    {
        try {
            return (new EasyPayService($this->getConfig()))->createPayment((array) $param);
        } catch (\Throwable $e) {
            return [
                'status' => 400,
                'msg'    => '暂时无法发起支付，请稍后重试或联系管理员检查支付配置。',
            ];
        }
    }

    private function migrate()
    {
        $prefix = $this->dbPrefix();
        if (preg_match('/^[A-Za-z0-9_]*$/', $prefix) !== 1) {
            throw new \RuntimeException('数据库表前缀配置无效');
        }
        $table = "`{$prefix}gateway_easy_pay_gateway_intent`";
        Db::execute(
            "CREATE TABLE IF NOT EXISTS `{$prefix}gateway_easy_pay_gateway_intent` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '记录编号',
  `out_trade_no` varchar(64) NOT NULL DEFAULT '' COMMENT '商户订单号',
  `order_id` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '订单编号',
  `expected_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '发起支付金额',
  `requested_type` varchar(20) NOT NULL DEFAULT 'cashier' COMMENT '请求支付方式',
  `merchant_id` varchar(32) NOT NULL DEFAULT '' COMMENT '商户编号',
  `status` varchar(20) NOT NULL DEFAULT 'initiated' COMMENT '状态',
  `platform_trade_no` varchar(64) NOT NULL DEFAULT '' COMMENT '支付平台流水号，未收到回调时为空串',
  `platform_trade_no_unique` varchar(64) GENERATED ALWAYS AS (NULLIF(`platform_trade_no`, '')) STORED COMMENT '仅非空平台流水参与唯一约束',
  `paid_time` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '支付时间',
  `create_time` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '创建时间',
  `update_time` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_out_trade_no` (`out_trade_no`),
  UNIQUE KEY `uk_platform_trade_no_unique` (`platform_trade_no_unique`),
  KEY `idx_order_status` (`order_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='易支付发起金额与回调核对快照';"
        );

        // An old installation has a nullable trade number with a unique index.
        // Switch that index to the generated key in one DDL statement before
        // replacing NULLs. An interrupted upgrade can safely run again.
        $columns = Db::query("SHOW COLUMNS FROM {$table}");
        $byName = [];
        foreach ($columns as $column) {
            $byName[$column['Field']] = $column;
        }
        if (!isset($byName['platform_trade_no_unique'])) {
            $indexes = Db::query("SHOW INDEX FROM {$table}");
            $oldUnique = false;
            foreach ($indexes as $index) {
                if ($index['Key_name'] === 'uk_platform_trade_no' && (int) $index['Non_unique'] === 0) {
                    $oldUnique = true;
                }
            }
            if (!$oldUnique) {
                throw new \RuntimeException('平台流水唯一索引缺失，请先核对原表');
            }
            Db::execute("ALTER TABLE {$table}
  ADD COLUMN `platform_trade_no_unique` varchar(64)
    GENERATED ALWAYS AS (NULLIF(`platform_trade_no`, '')) STORED
    COMMENT '仅非空平台流水参与唯一约束',
  DROP INDEX `uk_platform_trade_no`,
  ADD UNIQUE KEY `uk_platform_trade_no_unique` (`platform_trade_no_unique`)");
        }
        if (($byName['platform_trade_no']['Null'] ?? '') === 'YES') {
            Db::execute("UPDATE {$table} SET `platform_trade_no` = '' WHERE `platform_trade_no` IS NULL");
            Db::execute("ALTER TABLE {$table}
  MODIFY COLUMN `platform_trade_no` varchar(64) NOT NULL DEFAULT ''
    COMMENT '支付平台流水号，未收到回调时为空串'");
        }
    }

    private function dbPrefix()
    {
        foreach (['database.prefix', 'database.connections.mysql.prefix'] as $key) {
            try {
                $prefix = (string) config($key);
                if ($prefix !== '') {
                    return $prefix;
                }
            } catch (\Throwable $e) {
            }
        }
        try {
            $config = Db::getConfig();
            if (is_array($config) && !empty($config['prefix'])) {
                return (string) $config['prefix'];
            }
        } catch (\Throwable $e) {
        }
        return 'idcsmart_';
    }
}
