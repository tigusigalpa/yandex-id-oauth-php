<?php
namespace Tigusigalpa\YandexID\Dto;

class TokenResponse
{
    public string $accessToken;
    public string $tokenType;
    public ?string $refreshToken;
    public ?int $expiresIn;
    public ?string $scope;
    public array $raw;

    public function __construct(array $data)
    {
        $this->accessToken = $data['access_token'] ?? '';
        $this->tokenType = $data['token_type'] ?? '';
        $this->refreshToken = $data['refresh_token'] ?? null;
        $this->expiresIn = isset($data['expires_in']) ? (int)$data['expires_in'] : null;
        $this->scope = $data['scope'] ?? null;
        $this->raw = $data;
    }

    public function isValid(): bool
    {
        return !empty($this->accessToken) && !empty($this->tokenType);
    }

    public function isExpired(): bool
    {
        if ($this->expiresIn === null) {
            return false;
        }
        
        return time() >= $this->expiresIn;
    }

    public function toArray(): array
    {
        return [
            'access_token' => $this->accessToken,
            'token_type' => $this->tokenType,
            'refresh_token' => $this->refreshToken,
            'expires_in' => $this->expiresIn,
            'scope' => $this->scope,
        ];
    }
}
