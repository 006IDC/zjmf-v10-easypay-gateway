<?php

use gateway\easy_pay_gateway\service\EasyPayConfigValidator;

require_once __DIR__ . '/service/EasyPayConfigValidator.php';

// V10 setting() and settingPost() already loaded the plugin row.
// getDefaultConfig() also includes this file, with an empty config.
$savedKey = (string) (json_decode(is_array($plugin ?? null) ? (string) ($plugin['config'] ?? '') : '', true)['merchant_key'] ?? '');
$hasMerchantKey = strlen($savedKey) >= 8 && strlen($savedKey) <= 128;
$saveError = '';
if (!empty($config) && is_array($config)) {
    $submitted = $config;
    if (($submitted['merchant_key'] ?? '') === '') {
        $submitted['merchant_key'] = $savedKey;
    }
    try {
        EasyPayConfigValidator::merchant($submitted);
        EasyPayConfigValidator::submitUrl($submitted['submit_url'] ?? '');
        EasyPayConfigValidator::callbackBaseUrl($submitted['callback_base_url'] ?? '');
    } catch (\RuntimeException $e) {
        $saveError = $e->getMessage();
    }
    unset($submitted);
    // A client cannot satisfy this validation-only field through extra input.
    unset($config['_plugin_config_error']);
}

unset($savedKey);

return [
    'module_name' => [
        'title' => '支付方式名称',
        'type'  => 'text',
        'value' => '易支付聚合网关',
        'tip'   => '显示在会员中心支付方式列表中的名称。',
        'size'  => 200,
        'rule'  => ['require' => true],
        'message' => ['require' => '请填写支付方式名称'],
    ],
    'merchant_id' => [
        'title' => '商户 ID',
        'type'  => 'text',
        'value' => '',
        'tip'   => '填写易支付服务商分配的数字商户 ID，例如 1001。',
        'size'  => 200,
        'rule'  => ['require' => true, 'number' => true],
        'message' => ['require' => '请填写商户 ID', 'number' => '商户 ID 必须是数字'],
    ],
    'merchant_key' => [
        'title' => '商户密钥',
        'type'  => 'password',
        'value' => '',
        'write_only' => true,
        'tip'   => $hasMerchantKey ? '已保存，留空保留原密钥，填写新值即可更换。' : '首次配置请填写服务商分配的商户密钥。',
        'size'  => 320,
        'rule'  => ['require' => !$hasMerchantKey],
        'message' => ['require' => '请填写商户密钥'],
    ],
    'submit_url' => [
        'title' => '收银台提交地址',
        'type'  => 'text',
        'value' => '',
        'tip'   => '请填写服务商提供的完整 HTTPS 提交地址，包含提交路径。',
        'size'  => 360,
        'rule'  => ['require' => true],
        'message' => ['require' => '请填写收银台提交地址'],
    ],
    'payment_type' => [
        'title' => '支付方式',
        'type'  => 'select',
        'options' => [
            'cashier'   => ['value' => 'cashier', 'label' => '聚合收银台（全部可用方式）'],
            'alipay'    => ['value' => 'alipay', 'label' => '支付宝'],
            'wxpay'     => ['value' => 'wxpay', 'label' => '微信支付'],
            'qqpay'     => ['value' => 'qqpay', 'label' => 'QQ 钱包'],
            'bank'      => ['value' => 'bank', 'label' => '银联支付'],
            'jdpay'     => ['value' => 'jdpay', 'label' => '京东支付'],
            'paypal'    => ['value' => 'paypal', 'label' => 'PayPal'],
            'douyinpay' => ['value' => 'douyinpay', 'label' => '抖音支付'],
        ],
        'value' => 'cashier',
        'tip'   => '选择聚合收银台时，由付款人在收银台选择实际支付平台。',
    ],
    'callback_base_url' => [
        'title' => '回调站点地址',
        'type'  => 'text',
        'value' => '',
        'tip'   => '例如 https://client.example.com；生产环境必须使用可公网访问的 HTTPS 地址。',
        'size'  => 360,
        'rule'  => ['require' => true],
        'message' => ['require' => '请填写回调站点地址'],
    ],
] + ($saveError !== '' ? ['_plugin_config_error' => [
    'title' => '配置校验',
    'type' => 'text',
    'value' => '',
    'rule' => ['require' => true],
    'message' => ['require' => $saveError],
]] : []);
