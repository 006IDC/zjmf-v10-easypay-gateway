# 易支付 V1 网关 1.0.0

让客户在 V10 账单页选择易支付付款。支持填写自己的收银台地址，收到有效付款通知后自动入账。

适用于智简魔方 V10 10.7.5 全新安装。原开源版站点请勿直接覆盖、降级或先卸载再安装，以免影响已有数据和配置。如已装过同名插件，请保留原包并先备份站点及数据库。

## 首次安装

下载 [easy_pay_gateway_1.0.0.zip](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.0/easy_pay_gateway_1.0.0.zip) 和 [SHA-256 校验文件](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.0/SHA256SUMS.txt)。校验后解压到 `public/plugins/`，保留包内目录层级。确认 `public/plugins/gateway/easy_pay_gateway/EasyPayGateway.php` 存在。

适用于 V10 10.7.5。先向支付服务商取得完整的 HTTPS 提交地址、商户号（PID）和商户密钥。只支持人民币收款。

[安装及使用说明](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.0/INSTALLATION.md)
