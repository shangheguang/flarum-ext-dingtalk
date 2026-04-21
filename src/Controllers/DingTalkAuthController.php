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
