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
