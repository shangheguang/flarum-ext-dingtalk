---
name: DingTalk OAuth Login Extension
description: Flarum extension for DingTalk QR code scan login
type: project
created: 2026-04-21
---

# Flarum 钉钉扫码登录扩展设计文档

## 概述

为 Flarum 论坛添加钉钉扫码登录功能，用户可以通过钉钉扫码快速登录论坛。

## 技术规格

- **包名**: `shangheguang/flarum-ext-dingtalk`
- **Flarum 版本**: 1.x
- **PHP 版本**: 8.2
- **OAuth 库**: `league/oauth2-client` ^2.0

## 扩展结构

```
flarum-ext-dingtalk/
├── composer.json
├── extend.php
├── LICENSE
├── README.md
├── js/
│   ├── admin.js
│   └── forum.js
├── resources/
│   └── locale/
│       └── zh-Hans.yml
└── src/
    ├── DingTalkProvider.php
    └── Controllers/
        └── DingTalkAuthController.php
```

## 核心功能

### 1. 后台设置

- AppKey 输入框
- AppSecret 输入框
- 启用/禁用开关

### 2. 前端登录

- 在登录页面显示"钉钉扫码登录"按钮
- 点击后跳转到钉钉授权页面
- 用户扫码确认后回调到论坛

### 3. 登录逻辑

- 使用钉钉手机号作为唯一标识
- 已绑定钉钉手机号 → 直接登录成功
- 未绑定 → 自动创建新用户并绑定钉钉手机号，登录成功

## 钉钉 OAuth 流程

```
用户点击登录
    ↓
跳转钉钉扫码页面
    ↓
用户扫码确认
    ↓
回调获取 authCode
    ↓
用 authCode 换取 accessToken
    ↓
获取用户手机号
    ↓
查找是否已绑定
    ├── 已绑定 → 登录成功
    └── 未绑定 → 创建用户并登录
```

## 钉钉 API 端点

- **授权页面**: `https://login.dingtalk.com/oauth2/auth`
- **获取 Token**: `https://api.dingtalk.com/v1.0/oauth2/userAccessToken`
- **获取用户信息**: `https://api.dingtalk.com/v1.0/contact/users/me`

## 数据存储

使用 Flarum 内置的 `login_providers` 表存储绑定关系：
- `provider`: `dingtalk`
- `identifier`: 钉钉手机号

## 依赖

- `flarum/core`: ^1.8
- `league/oauth2-client`: ^2.0
