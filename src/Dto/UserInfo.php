<?php
namespace Tigusigalpa\YandexID\Dto;

class UserInfo
{
    public string $id;
    public string $login;
    public ?string $firstName;
    public ?string $lastName;
    public ?string $displayName;
    public ?string $realName;
    public ?string $email;
    public ?string $defaultEmail;
    public ?string $defaultAvatarId;
    public ?bool $isAvatarEmpty;
    public ?array $avatars;
    public ?string $birthday;
    public ?bool $hasEmail;
    public ?bool $hasPhone;
    public ?string $phone;
    public array $raw;

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? '';
        $this->login = $data['login'] ?? '';
        $this->firstName = $data['first_name'] ?? null;
        $this->lastName = $data['last_name'] ?? null;
        $this->displayName = $data['display_name'] ?? null;
        $this->realName = $data['real_name'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->defaultEmail = $data['default_email'] ?? null;
        $this->defaultAvatarId = $data['default_avatar_id'] ?? null;
        $this->isAvatarEmpty = isset($data['is_avatar_empty']) ? (bool)$data['is_avatar_empty'] : null;
        $this->avatars = $data['avatars'] ?? null;
        $this->birthday = $data['birthday'] ?? null;
        $this->hasEmail = isset($data['has_email']) ? (bool)$data['has_email'] : null;
        $this->hasPhone = isset($data['has_phone']) ? (bool)$data['has_phone'] : null;
        $this->phone = $data['phone'] ?? null;
        $this->raw = $data;
    }

    public function getFullName(): ?string
    {
        $parts = array_filter([$this->firstName, $this->lastName]);
        return empty($parts) ? null : implode(' ', $parts);
    }

    public function getDisplayName(): ?string
    {
        return $this->displayName ?? $this->getFullName() ?? $this->login;
    }

    public function getPrimaryEmail(): ?string
    {
        return $this->defaultEmail ?? $this->email;
    }

    public function hasAvatar(): bool
    {
        return !$this->isAvatarEmpty && !empty($this->defaultAvatarId);
    }

    public function getAvatarUrl(string $size = 'islands-200'): ?string
    {
        if (!$this->hasAvatar()) {
            return null;
        }

        return "https://avatars.yandex.net/get-yapic/{$this->defaultAvatarId}/{$size}";
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'login' => $this->login,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'display_name' => $this->displayName,
            'real_name' => $this->realName,
            'email' => $this->email,
            'default_email' => $this->defaultEmail,
            'default_avatar_id' => $this->defaultAvatarId,
            'is_avatar_empty' => $this->isAvatarEmpty,
            'avatars' => $this->avatars,
            'birthday' => $this->birthday,
            'has_email' => $this->hasEmail,
            'has_phone' => $this->hasPhone,
            'phone' => $this->phone,
            'full_name' => $this->getFullName(),
            'display_name_full' => $this->getDisplayName(),
            'primary_email' => $this->getPrimaryEmail(),
            'avatar_url' => $this->getAvatarUrl(),
        ];
    }
}
