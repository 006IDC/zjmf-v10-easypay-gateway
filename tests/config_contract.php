<?php

function settingsForm(array $values)
{
    // Validate exactly the array V10 will persist, without relying on its outer request.
    $config = $values;
    $fields = include __DIR__ . '/../plugins/gateway/easy_pay_gateway/config.php';
    return [$fields, $config];
}

[$defaults] = settingsForm([]);
if (isset($defaults['_plugin_config_error'])) throw new RuntimeException('Default config included save-only fields');
$valid = [
    'module_name' => '易支付', 'merchant_id' => '1001', 'merchant_key' => bin2hex(random_bytes(12)),
    'submit_url' => 'https://203.0.113.10/submit.php',
    'payment_type' => 'cashier', 'callback_base_url' => 'https://203.0.113.11',
];
foreach ([
    [],
    ['merchant_id' => 'abc'], ['merchant_id' => '0'], ['merchant_key' => 'short'],
    ['submit_url' => 'http://cashier.example.com/submit.php'],
    ['submit_url' => 'https://cashier.example.com'],
    ['submit_url' => 'https://pay.example.com/submit.php'],
    ['submit_url' => 'https://pay.example.com' . './submit.php'],
    ['submit_url' => 'https://cashier.example.com/submit.php'],
    ['submit_url' => 'https://a-.example.com/submit.php'],
    ['submit_url' => 'https://203.0.113.10:0/submit.php'],
    ['callback_base_url' => 'http://client.example.com'],
    ['callback_base_url' => 'https://client.example.com'],
    ['callback_base_url' => 'https://client.example.com' . '.'],
    ['callback_base_url' => 'https://a-.example.com'],
    ['callback_base_url' => 'https://203.0.113.11:0'],
] as $change) {
    [$fields, $config] = settingsForm(array_replace($valid, $change));
    if ($change === []) {
        if (isset($fields['_plugin_config_error'])) throw new RuntimeException('Valid settings rejected');
    } elseif (!isset($fields['_plugin_config_error'])) {
        throw new RuntimeException('Invalid settings accepted: ' . json_encode(array_keys($change)));
    }
}
[$fields, $config] = settingsForm(array_replace($valid, ['merchant_key' => 'bad', '_plugin_config_error' => 'yes']));
if (!isset($fields['_plugin_config_error']) || isset($config['_plugin_config_error'])) {
    throw new RuntimeException('Extra error field bypassed validation');
}
echo "PASS config save contract\n";
