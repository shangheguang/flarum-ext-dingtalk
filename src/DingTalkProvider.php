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
        return ['openid'];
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
