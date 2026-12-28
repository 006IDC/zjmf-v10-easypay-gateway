# 智简魔方 V10 · 易支付 V1 网关

客户在 V10 账单页选择易支付，完成付款并收到有效支付通知后自动入账。仅支持人民币收款。

适用版本 **V10 10.7.5** · 应用版本 **1.0.0** · 应用标识 `EasyPayGateway` · [MIT 许可](LICENSE)

[智简魔方应用市场 #2857](https://my.idcsmart.com/shop/shop_detail.html?id=2857) · [下载首装包 1.0.0-r2](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.0-r2/easy_pay_gateway_1.0.0.zip) · [SHA-256 校验](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.0-r2/SHA256SUMS.txt) · [提交问题](https://github.com/006IDC/zjmf-v10-easypay-gateway/issues)

首次安装可从应用市场获取，也可按下文手动安装 GitHub 首装包。两种方式任选一种。GitHub 自动生成的 Source code 压缩包仅供查阅源码。

`r2` 是打包修订号，已安装 1.0.0 的站点无需重装。

需自行申请易支付商户并配置 HTTPS 收银台地址。[安装说明](docs/INSTALLATION.md)

## 全新安装（GitHub 首装包）

先向服务商取得完整的 HTTPS 提交地址、商户号（PID）和商户密钥。只支持人民币收款。

1. 点击上方的「下载首装包」，解压 `easy_pay_gateway_1.0.0.zip`。
2. 找到解压后的 `gateway/easy_pay_gateway`，只把 **`easy_pay_gateway` 这个文件夹** 上传到 V10 站点的 `public/plugins/gateway/` 目录。
3. 打开 V10 后台的「支付接口管理」，找到「易支付聚合网关」，点击「安装」，再确认已启用。

## 接入自己的收银台

1. 在「支付接口管理」找到「易支付聚合网关」，打开配置。
2. 填入服务商提供的提交地址、PID 和商户密钥，设置回调站点地址，选好支付方式并保存。
3. 打开一张待付款账单，确认能选到易支付。正式收款前，用服务商的测试通道核对收款结果。

**付款后跳回网站不代表已经入账。请以 V10 账单的付款状态为准。**

## 已安装站点如何升级

1. 确认站点已获授权，在 V10 后台打开「应用 → 应用列表 → 其他应用升级」。只选择标识为 `EasyPayGateway`、支持当前版本升级且兼容本站的更高版本。
2. 没有更新提示时，请先核对授权、安装来源和版本。请勿直接覆盖、降级或卸载重装。自装版、改装版或来源不明的同名应用，请先确认迁移方案。
3. 升级前备份站点文件及数据库，先在测试站验证。通过上述入口升级后，确认后台显示目标版本。在测试环境核对收银台跳转、异步通知和账单状态，确认同一订单只入账一次。

由[零零陆云计算](https://github.com/006IDC)独立维护。智简魔方和第三方组件按各自许可使用。
