# 钉钉扫码登录扩展实现计划

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 为 Flarum 1.x 创建钉钉扫码登录扩展，支持用户通过钉钉扫码自动注册/登录

**Architecture:** 使用 league/oauth2-client 库实现 OAuth2 流程，自定义 DingTalk Provider 处理钉钉 API，通过 Flarum 的登录提供者机制集成

**Tech Stack:** PHP 8.2, Flarum 1.x, league/oauth2-client, JavaScript (Mithril)

---

## 文件结构

```
flarum-ext-dingtalk/
├── composer.json              # 包定义和依赖
├── extend.php                 # Flarum 扩展入口
├── LICENSE                    # MIT 许可证
├── README.md                  # 使用说明
├── js/
│   ├── admin.js              # 后台设置页面
│   └── forum.js              # 前端登录按钮
├── resources/
│   └── locale/
│       └── zh-Hans.yml       # 中文语言包
└── src/
    ├── DingTalkProvider.php  # OAuth2 Provider 实现
    └── Controllers/
        └── DingTalkAuthController.php  # 登录回调处理
```

---

### Task 1: 创建项目基础结构

**Files:**
- Create: `composer.json`
- Create: `LICENSE`
- Create: `README.md`

- [ ] **Step 1: 创建 composer.json**

```json
{
    "name": "shangheguang/flarum-ext-dingtalk",
    "description": "DingTalk OAuth login for Flarum",
    "type": "flarum-extension",
    "keywords": ["flarum", "dingtalk", "oauth", "login"],
    "license": "MIT",
    "require": {
        "flarum/core": "^1.8",
        "league/oauth2-client": "^2.7"
    },
    "require-dev": {
        "flarum/testing": "^1.0"
    },
    "autoload": {
        "psr-4": {
            "Shangheguang\\DingTalk\\": "src/"
        }
    },
    "extra": {
        "flarum-extension": {
            "title": "DingTalk Login",
            "icon": {
                "name": "fab fa-dingtalk",
                "backgroundColor": "#0089FF",
                "color": "#fff"
            }
        }
    }
}
```

- [ ] **Step 2: 创建 LICENSE 文件**

```
MIT License

Copyright (c) 2026 shangheguang

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

- [ ] **Step 3: 创建 README.md**

```markdown
# Flarum DingTalk Login

钉钉扫码登录扩展，让用户可以通过钉钉扫码快速登录 Flarum 论坛。

## 安装

```bash
composer require shangheguang/flarum-ext-dingtalk
```

## 配置

1. 在钉钉开放平台创建网站应用，获取 AppKey 和 AppSecret
2. 在 Flarum 后台扩展设置中填入 AppKey 和 AppSecret
3. 启用扩展

## 使用

用户在登录页面点击"钉钉登录"按钮，扫码确认后自动登录。
```

- [ ] **Step 4: 创建目录结构**

```bash
mkdir -p js resources/locale src/Controllers
```

---

### Task 2: 实现 DingTalk OAuth Provider

**Files:**
- Create: `src/DingTalkProvider.php`

- [ ] **Step 1: 创建 DingTalkProvider 类**

```php
<?php

namespace Shangheguang\DingTalk;

use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessToken;
use League\OAuth2\Client\Tool\BearerAuthorizationTrait;
use Psr\Http\Message\ResponseInterface;

class DingTalkProvider extends AbstractProvider
{
    use BearerAuthorizationTrait;

    protected string $appId;

    public function __construct(array $options = [], array $collaborators = [])
    {
        parent::__construct($options, $collaborators);
        $this->appId = $options['appId'] ?? '';
    }

    public function getBaseAuthorizationUrl(): string
    {
        return 'https://login.dingtalk.com/oauth2/auth';
    }

    public function getBaseAccessTokenUrl(array $params): string
    {
        return 'https://api.dingtalk.com/v1.0/oauth2/userAccessToken';
    }

    public function getResourceOwnerDetailsUrl(AccessToken $token): string
    {
        return 'https://api.dingtalk.com/v1.0/contact/users/me';
    }

    protected function getDefaultScopes(): array
    {
        return ['openid', 'corpid'];
    }

    protected function getAuthorizationParameters(array $options): array
    {
        return array_merge(parent::getAuthorizationParameters($options), [
            'appid' => $this->appId,
            'prompt' => 'consent',
        ]);
    }

    protected function checkResponse(ResponseInterface $response, $data): void
    {
        if ($response->getStatusCode() >= 400) {
            throw new IdentityProviderException(
                $data['message'] ?? 'Unknown error',
                $response->getStatusCode(),
                $data
            );
        }
    }

    protected function createResourceOwner(array $response, AccessToken $token): DingTalkResourceOwner
    {
        return new DingTalkResourceOwner($response);
    }

    protected function getAccessTokenOptions(array $params): array
    {
        $options = parent::getAccessTokenOptions($params);
        $options['headers']['Content-Type'] = 'application/json';
        return $options;
    }

    public function getAccessTokenRequest(array $params): \Psr\Http\Message\RequestInterface
    {
        $method = $this->getAccessTokenMethod();
        $url = $this->getAccessTokenUrl($params);
        $options = $this->getAccessTokenOptions($params);

        return $this->getRequest($method, $url, $options);
    }

    protected function prepareAccessTokenResponse(array $result): array
    {
        return $result;
    }
}
```

- [ ] **Step 2: 创建 DingTalkResourceOwner 类**

在 `src/DingTalkResourceOwner.php` 中：

```php
<?php

namespace Shangheguang\DingTalk;

use League\OAuth2\Client\Tool\ArrayAccessorTrait;
use League\OAuth2\Client\Provider\ResourceOwnerInterface;

class DingTalkResourceOwner implements ResourceOwnerInterface
{
    use ArrayAccessorTrait;

    protected array $response;

    public function __construct(array $response)
    {
        $this->response = $response;
    }

    public function getId(): string
    {
        return $this->response['openId'] ?? '';
    }

    public function getMobile(): string
    {
        return $this->response['mobile'] ?? '';
    }

    public function getNickName(): string
    {
        return $this->response['nickName'] ?? '';
    }

    public function getAvatarUrl(): ?string
    {
        return $this->response['avatarUrl'] ?? null;
    }

    public function getEmail(): ?string
    {
        return $this->response['email'] ?? null;
    }

    public function toArray(): array
    {
        return $this->response;
    }
}
```

---

### Task 3: 实现登录控制器

**Files:**
- Create: `src/Controllers/DingTalkAuthController.php`

- [ ] **Step 1: 创建 DingTalkAuthController**

```php
<?php

namespace Shangheguang\DingTalk\Controllers;

use Flarum\Forum\Auth\ResponseFactory;
use Flarum\Http\UrlGenerator;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\LoginProvider;
use Flarum\User\User;
use Illuminate\Support\Str;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ResponseInterface;
use Shangheguang\DingTalk\DingTalkProvider;

class DingTalkAuthController implements RequestHandlerInterface
{
    protected ResponseFactory $response;
    protected SettingsRepositoryInterface $settings;
    protected UrlGenerator $url;

    public function __construct(ResponseFactory $response, SettingsRepositoryInterface $settings, UrlGenerator $url)
    {
        $this->response = $response;
        $this->settings = $settings;
        $this->url = $url;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $queryParams = $request->getQueryParams();
        $authCode = $queryParams['authCode'] ?? $queryParams['code'] ?? null;

        if (!$authCode) {
            return $this->response->error('No auth code provided');
        }

        $provider = $this->getProvider();

        try {
            // 获取 access token
            $accessToken = $provider->getAccessToken('authorization_code', [
                'code' => $authCode,
            ]);

            // 获取用户信息
            $resourceOwner = $provider->getResourceOwner($accessToken);
            $mobile = $resourceOwner->getMobile();

            if (empty($mobile)) {
                return $this->response->error('Unable to get mobile from DingTalk');
            }

            // 查找已绑定的用户
            $loginProvider = LoginProvider::where('provider', 'dingtalk')
                ->where('identifier', $mobile)
                ->first();

            if ($loginProvider) {
                // 已绑定，直接登录
                return $this->response->make($loginProvider->user);
            }

            // 未绑定，创建新用户
            $user = $this->createUser($resourceOwner);

            // 绑定登录提供者
            $user->loginProviders()->create([
                'provider' => 'dingtalk',
                'identifier' => $mobile,
            ]);

            return $this->response->make($user);

        } catch (\Exception $e) {
            return $this->response->error($e->getMessage());
        }
    }

    protected function getProvider(): DingTalkProvider
    {
        return new DingTalkProvider([
            'appId' => $this->settings->get('shangheguang-dingtalk.app_key'),
            'clientSecret' => $this->settings->get('shangheguang-dingtalk.app_secret'),
            'redirectUri' => $this->url->to('forum')->route('dingtalk.auth'),
        ]);
    }

    protected function createUser($resourceOwner): User
    {
        $mobile = $resourceOwner->getMobile();
        $nickname = $resourceOwner->getNickName() ?: '用户' . Str::random(6);

        $user = User::register(
            $nickname,
            $mobile . '@dingtalk.placeholder',
            Str::random(20)
        );

        $user->activate();
        $user->save();

        return $user;
    }
}
```

---

### Task 4: 创建扩展入口文件

**Files:**
- Create: `extend.php`

- [ ] **Step 1: 创建 extend.php**

```php
<?php

namespace Shangheguang\DingTalk;

use Flarum\Extend;
use Flarum\Foundation\Application;
use Shangheguang\DingTalk\Controllers\DingTalkAuthController;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js'),

    new Extend\Locales(__DIR__.'/resources/locale'),

    (new Extend\Routes('forum'))
        ->get('/dingtalk/auth', 'dingtalk.auth', DingTalkAuthController::class),

    (new Extend\Settings())
        ->serializeToForum('shangheguang-dingtalk.app_key', 'shangheguang-dingtalk.app_key', 'strVal')
        ->serializeToForum('shangheguang-dingtalk.enabled', 'shangheguang-dingtalk.enabled', 'boolVal'),
];
```

---

### Task 5: 创建前端登录按钮

**Files:**
- Create: `js/forum.js`
- Create: `js/package.json`

- [ ] **Step 1: 创建 js/package.json**

```json
{
  "name": "@shangheguang/flarum-ext-dingtalk",
  "private": true,
  "dependencies": {
    "flarum-webpack-config": "^2.0.0",
    "webpack": "^5.0.0",
    "webpack-cli": "^5.0.0"
  },
  "scripts": {
    "build": "webpack --mode production",
    "dev": "webpack --mode development --watch"
  }
}
```

- [ ] **Step 2: 创建 js/forum.js**

```javascript
import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import LogInButtons from 'flarum/forum/components/LogInButtons';
import Button from 'flarum/common/components/Button';

app.initializers.add('shangheguang-dingtalk', () => {
  extend(LogInButtons.prototype, 'items', function(items) {
    const appKey = app.forum.attribute('shangheguang-dingtalk.app_key');
    const enabled = app.forum.attribute('shangheguang-dingtalk.enabled');

    if (!enabled || !appKey) {
      return;
    }

    items.add(
      'dingtalk',
      Button.component(
        {
          className: 'Button LogInButton LogInButton--dingtalk',
          icon: 'fab fa-dingtalk',
          onclick: () => {
            const redirectUri = app.forum.attribute('baseUrl') + '/dingtalk/auth';
            const authUrl = `https://login.dingtalk.com/oauth2/auth?appid=${appKey}&redirect_uri=${encodeURIComponent(redirectUri)}&response_type=code&scope=openid&prompt=consent`;
            window.location.href = authUrl;
          },
        },
        '钉钉登录'
      )
    );
  });
});
```

- [ ] **Step 3: 创建 js/admin.js**

```javascript
import app from 'flarum/admin/app';

app.initializers.add('shangheguang-dingtalk', () => {
  app.extensionData
    .for('shangheguang-dingtalk')
    .registerSetting({
      setting: 'shangheguang-dingtalk.enabled',
      type: 'boolean',
      label: '启用钉钉登录',
    })
    .registerSetting({
      setting: 'shangheguang-dingtalk.app_key',
      type: 'text',
      label: 'AppKey',
    })
    .registerSetting({
      setting: 'shangheguang-dingtalk.app_secret',
      type: 'password',
      label: 'AppSecret',
    });
});
```

- [ ] **Step 4: 创建 webpack.config.js**

```javascript
const config = require('flarum-webpack-config');

module.exports = config();
```

---

### Task 6: 创建语言包

**Files:**
- Create: `resources/locale/zh-Hans.yml`

- [ ] **Step 1: 创建中文语言包**

```yaml
shangheguang-dingtalk:
  admin:
    settings:
      enabled_label: 启用钉钉登录
      app_key_label: AppKey
      app_secret_label: AppSecret

  forum:
    log_in:
      with_dingtalk_button: 钉钉登录
```

---

### Task 7: 构建和测试

**Files:**
- None (验证步骤)

- [ ] **Step 1: 安装 PHP 依赖**

```bash
/opt/homebrew/opt/php@8.2/bin/php /opt/homebrew/bin/composer install
```

- [ ] **Step 2: 安装 JS 依赖并构建**

```bash
cd js && npm install && npm run build
```

- [ ] **Step 3: 验证扩展可以被识别**

```bash
/opt/homebrew/opt/php@8.2/bin/php /opt/homebrew/bin/composer validate
```

---

## 验收标准

1. 扩展可以通过 `composer require shangheguang/flarum-ext-dingtalk` 安装
2. 后台可以配置 AppKey 和 AppSecret
3. 登录页面显示"钉钉登录"按钮
4. 点击按钮跳转到钉钉扫码页面
5. 扫码后能正确获取用户手机号
6. 新用户自动创建并登录
7. 已绑定用户直接登录
