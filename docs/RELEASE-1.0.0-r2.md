# 易支付 V1 网关 1.0.0-r2

本次仅修订 GitHub 首次安装包，移除旧的离线升级清单。插件运行文件未变，V10 中的版本仍为 1.0.0。已安装的站点无需重装，请勿直接覆盖。

适用于智简魔方 V10 10.7.5 全新安装。后续升级请在智简魔方后台「应用 → 应用列表 → 其他应用升级」查看兼容的新版本。

## 首次安装

下载 [easy_pay_gateway_1.0.0.zip](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.0-r2/easy_pay_gateway_1.0.0.zip) 和 [SHA-256 校验文件](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.0-r2/SHA256SUMS.txt)。校验后解压到 `public/plugins/`，保留包内目录层级。确认 `public/plugins/gateway/easy_pay_gateway/EasyPayGateway.php` 存在。

适用于 V10 10.7.5。先向支付服务商取得完整的 HTTPS 提交地址、商户号（PID）和商户密钥。只支持人民币收款。

[安装及使用说明](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.0-r2/INSTALLATION.md)
