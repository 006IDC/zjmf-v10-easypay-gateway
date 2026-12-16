# 智简魔方 V10 · 易支付 V1 网关

客户在 V10 账单页选择易支付，完成付款并收到有效支付通知后自动入账。仅支持人民币收款。

适用于智简魔方业务系统 V10 10.7.5 全新安装。需自行申请易支付商户并配置 HTTPS 收银台地址。

**[下载 GitHub 安装包 1.0.0（ZIP）](https://github.com/006IDC/zjmf-v10-easypay-gateway/releases/download/v1.0.0/easy_pay_gateway_1.0.0.zip)** · [安装说明](docs/INSTALLATION.md) · [提交问题](https://github.com/006IDC/zjmf-v10-easypay-gateway/issues/new) · [官网](https://www.006idc.cn/)

## 第一次安装

先向服务商取得完整的 HTTPS 提交地址、商户号（PID）和商户密钥。只支持人民币收款。

1. 点上面的下载链接，解压 `easy_pay_gateway_1.0.0.zip`。如果从 GitHub 发行页下载，选同名文件，跳过 GitHub 自动生成的 Source code 压缩包。
2. 找到解压后的 `gateway/easy_pay_gateway`，只把 **`easy_pay_gateway` 这个文件夹** 上传到V10 网站根目录下的 `public/plugins/gateway/` 下。
3. 打开 V10 后台的「支付接口管理」，找到「易支付聚合网关」，点击「安装」，再确认已启用。

## 接入自己的收银台

1. 在「支付接口管理」找到「易支付聚合网关」，打开配置。
2. 填入服务商提供的提交地址、PID 和商户密钥，设置回调站点地址，选好支付方式并保存。
3. 打开一张待付款账单，确认能选到易支付。正式收款前，用服务商的测试通道核对收款结果。

**付款后跳回网站不代表已经入账。请以 V10 账单的付款状态为准。**

## 已经装过同名插件的站点

适用于智简魔方 V10 10.7.5 全新安装。原开源版站点请勿直接覆盖、降级或先卸载再安装，以免影响已有数据和配置。如已装过同名插件，请保留原包并先备份站点及数据库。

[兼容说明](docs/COMPATIBILITY.md) · [MIT 许可](LICENSE) · [第三方声明](THIRD_PARTY_NOTICES.md) · [安全反馈](SECURITY.md)

由[零零陆云计算](https://github.com/006IDC)独立维护。智简魔方和第三方组件按各自许可使用。
