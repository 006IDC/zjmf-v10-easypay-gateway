# 易支付 V1 网关 1.0.1

升级支付意图表，允许多笔待支付订单同时保留空流水号，已填写的平台流水号仍须唯一。保留已有商户配置和历史支付记录。应用标识仍为 `EasyPayGateway`。

## 全新安装

适用于智简魔方 V10 10.7.5。下载 [easy_pay_gateway_1.0.1.zip](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.1/easy_pay_gateway_1.0.1.zip) 和 [SHA-256 校验文件](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.1/SHA256SUMS.txt)。校验后解压到 `public/plugins/`，保留包内目录层级。确认 `public/plugins/gateway/easy_pay_gateway/EasyPayGateway.php` 存在。

## 从 1.0.0 升级

先备份站点文件和数据库，在智简魔方后台「应用 → 应用列表 → 其他应用升级」查看兼容更新。若未显示新版本，请等待官方渠道提供更新。请勿直接覆盖或卸载重装。

升级账户需有修改表结构的权限。请在测试站核对支付记录、异步通知和对账结果。仅支持易支付 V1 人民币收款。

[安装说明](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.1/INSTALLATION.md) · [兼容性](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.1/COMPATIBILITY.md)
