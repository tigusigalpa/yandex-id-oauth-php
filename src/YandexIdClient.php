<?php
namespace Tigusigalpa\YandexID;

use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Tigusigalpa\YandexID\Exceptions\InvalidRequestException;
use Tigusigalpa\YandexID\Exceptions\InvalidStateException;
use Tigusigalpa\YandexID\Exceptions\ApiException;
use Tigusigalpa\YandexID\Dto\TokenResponse;
use Tigusigalpa\YandexID\Dto\UserInfo;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class YandexIdClient
{
    protected string $clientId;
    protected string $clientSecret;
    protected ?string $redirectUri;
    protected string $scope;
    protected bool $forceConfirm;
    protected string $authBase;
    protected string $userInfoEndpoint;
    protected string $userInfoAuth;
    protected Client $http;
    protected LoggerInterface $logger;

    public function __construct(string $clientId, string $clientSecret, ?string $redirectUri = null, string $scope = '', bool $forceConfirm = false, string $authBase = 'https://oauth.yandex.ru', string $userInfoEndpoint = 'https://login.yandex.ru/info', string $userInfoAuth = 'OAuth', ?Client $http = null, ?LoggerInterface $logger = null)
    {
        if (empty($clientId)) {
            throw InvalidRequestException::missingParameter('client_id');
        }
        if (empty($clientSecret)) {
            throw InvalidRequestException::missingParameter('client_secret');
        }
        if (!filter_var($authBase, FILTER_VALIDATE_URL)) {
            throw InvalidRequestException::invalidParameter('auth_base', 'must be a valid URL');
        }
        if (!filter_var($userInfoEndpoint, FILTER_VALIDATE_URL)) {
            throw InvalidRequestException::invalidParameter('user_info_endpoint', 'must be a valid URL');
        }
        
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->redirectUri = $redirectUri;
        $this->scope = $scope;
        $this->forceConfirm = $forceConfirm;
        $this->authBase = $authBase;
        $this->userInfoEndpoint = $userInfoEndpoint;
        $this->userInfoAuth = $userInfoAuth;
        $this->logger = $logger ?: new NullLogger();
        $this->http = $http ?: new Client([
            'base_uri' => $this->authBase,
            'timeout' => 30,
            'connect_timeout' => 10
        ]);
    }

    protected function buildQuery(array $params): string
    {
        ksort($params);
        return http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    protected function base64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function generateState(int $bytes = 16): string
    {
        return $this->base64url(random_bytes($bytes));
    }

    public function validateState(string $received, string $expected): bool
    {
        if (empty($received) || empty($expected)) {
            throw InvalidStateException::create($received, $expected);
        }
        return hash_equals($expected, $received);
    }

    public function generatePkce(int $bytes = 32): array
    {
        $verifier = $this->base64url(random_bytes($bytes));
        $challenge = $this->base64url(hash('sha256', $verifier, true));
        return ['verifier' => $verifier, 'challenge' => $challenge, 'method' => 'S256'];
    }

    public function authUrl(?string $state = null, ?string $prompt = null, ?array $pkce = null): string
    {
        $params = [
            'response_type' => 'code',
            'client_id' => $this->clientId,
        ];
        if ($this->redirectUri) $params['redirect_uri'] = $this->redirectUri;
        if ($this->scope) $params['scope'] = $this->scope;
        if ($this->forceConfirm) $params['force_confirm'] = 1;
        if ($state) $params['state'] = $state;
        if ($prompt) $params['prompt'] = $prompt;
        if ($pkce && isset($pkce['challenge'], $pkce['method'])) {
            $params['code_challenge'] = $pkce['challenge'];
            $params['code_challenge_method'] = $pkce['method'];
        }
        $qs = $this->buildQuery($params);
        return rtrim($this->authBase, '/') . '/authorize?' . $qs;
    }

    public function authUrlWithPkce(?string $state = null, ?string $prompt = null, int $bytes = 32): array
    {
        $pkce = $this->generatePkce($bytes);
        $s = $state ?: $this->generateState();
        $url = $this->authUrl($s, $prompt, $pkce);
        return ['url' => $url, 'state' => $s, 'verifier' => $pkce['verifier'], 'challenge' => $pkce['challenge'], 'method' => $pkce['method']];
    }

    public function exchangeCode(string $code): TokenResponse
    {
        if (empty($code)) {
            throw InvalidRequestException::missingParameter('code');
        }
        
        $this->logger->debug('Exchanging authorization code for access token', ['client_id' => $this->clientId]);
        
        $params = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ];
        if ($this->redirectUri) $params['redirect_uri'] = $this->redirectUri;
        
        try {
            $res = $this->http->request('POST', '/token', [RequestOptions::FORM_PARAMS => $params]);
            $body = (string)$res->getBody();
            $data = json_decode($body, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->logger->error('Invalid JSON response from token endpoint', ['error' => json_last_error_msg()]);
                throw new ApiException('Invalid JSON response from token endpoint: ' . json_last_error_msg());
            }
            
            $tokenResponse = new TokenResponse($data);
            if (!$tokenResponse->isValid()) {
                throw new ApiException('Invalid token response from Yandex ID');
            }
            
            $this->logger->info('Successfully exchanged code for access token');
            return $tokenResponse;
        } catch (\GuzzleHttp\Exception\GuzzleException $e) {
            $this->logger->error('Failed to exchange code for token', ['error' => $e->getMessage()]);
            throw ApiException::fromResponse($e->getResponse() ?? null, 'Failed to exchange code for token: ' . $e->getMessage());
        }
    }

    public function exchangeCodeWithPkce(string $code, string $codeVerifier): TokenResponse
    {
        if (empty($code)) {
            throw InvalidRequestException::missingParameter('code');
        }
        if (empty($codeVerifier)) {
            throw InvalidRequestException::missingParameter('code_verifier');
        }
        
        $this->logger->debug('Exchanging authorization code with PKCE for access token', ['client_id' => $this->clientId]);
        
        $params = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $this->clientId,
            'code_verifier' => $codeVerifier,
        ];
        if ($this->redirectUri) $params['redirect_uri'] = $this->redirectUri;
        
        try {
            $res = $this->http->request('POST', '/token', [RequestOptions::FORM_PARAMS => $params]);
            $body = (string)$res->getBody();
            $data = json_decode($body, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->logger->error('Invalid JSON response from token endpoint', ['error' => json_last_error_msg()]);
                throw new ApiException('Invalid JSON response from token endpoint: ' . json_last_error_msg());
            }
            
            $tokenResponse = new TokenResponse($data);
            if (!$tokenResponse->isValid()) {
                throw new ApiException('Invalid token response from Yandex ID');
            }
            
            $this->logger->info('Successfully exchanged code with PKCE for access token');
            return $tokenResponse;
        } catch (\GuzzleHttp\Exception\GuzzleException $e) {
            $this->logger->error('Failed to exchange code for token with PKCE', ['error' => $e->getMessage()]);
            throw ApiException::fromResponse($e->getResponse() ?? null, 'Failed to exchange code for token with PKCE: ' . $e->getMessage());
        }
    }

    public function refreshToken(string $refreshToken): TokenResponse
    {
        if (empty($refreshToken)) {
            throw InvalidRequestException::missingParameter('refresh_token');
        }
        
        $this->logger->debug('Refreshing access token', ['client_id' => $this->clientId]);
        
        $params = [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ];
        
        try {
            $res = $this->http->request('POST', '/token', [RequestOptions::FORM_PARAMS => $params]);
            $body = (string)$res->getBody();
            $data = json_decode($body, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->logger->error('Invalid JSON response from token endpoint', ['error' => json_last_error_msg()]);
                throw new ApiException('Invalid JSON response from token endpoint: ' . json_last_error_msg());
            }
            
            $tokenResponse = new TokenResponse($data);
            if (!$tokenResponse->isValid()) {
                throw new ApiException('Invalid token response from Yandex ID');
            }
            
            $this->logger->info('Successfully refreshed access token');
            return $tokenResponse;
        } catch (\GuzzleHttp\Exception\GuzzleException $e) {
            $this->logger->error('Failed to refresh token', ['error' => $e->getMessage()]);
            throw ApiException::fromResponse($e->getResponse() ?? null, 'Failed to refresh token: ' . $e->getMessage());
        }
    }

    public function getUserInfo(string $accessToken, string $format = 'json'): UserInfo
    {
        if (empty($accessToken)) {
            throw InvalidRequestException::missingParameter('access_token');
        }
        if (!in_array($format, ['json', 'xml'])) {
            throw InvalidRequestException::invalidParameter('format', 'must be "json" or "xml"');
        }
        
        $this->logger->debug('Fetching user info', ['format' => $format]);
        
        $headers = [];
        if (strtolower($this->userInfoAuth) === 'bearer') {
            $headers['Authorization'] = 'Bearer ' . $accessToken;
        } else {
            $headers['Authorization'] = 'OAuth ' . $accessToken;
        }
        
        $client = new Client(['timeout' => 30]);
        
        try {
            $res = $client->request('GET', $this->userInfoEndpoint, [
                RequestOptions::HEADERS => $headers,
                RequestOptions::QUERY => ['format' => $format]
            ]);
            $body = (string)$res->getBody();
            $data = json_decode($body, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->logger->error('Invalid JSON response from user info endpoint', ['error' => json_last_error_msg()]);
                throw new ApiException('Invalid JSON response from user info endpoint: ' . json_last_error_msg());
            }
            
            $userInfo = new UserInfo($data);
            $this->logger->info('Successfully fetched user info');
            return $userInfo;
        } catch (\GuzzleHttp\Exception\GuzzleException $e) {
            $this->logger->error('Failed to get user info', ['error' => $e->getMessage()]);
            throw ApiException::fromResponse($e->getResponse() ?? null, 'Failed to get user info: ' . $e->getMessage());
        }
    }

    public function revokeToken(string $accessToken): bool
    {
        if (empty($accessToken)) {
            throw InvalidRequestException::missingParameter('access_token');
        }
        
        $this->logger->debug('Revoking access token');
        
        $params = [
            'access_token' => $accessToken,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ];
        
        try {
            $res = $this->http->request('POST', '/revoke_token', [RequestOptions::FORM_PARAMS => $params]);
            $success = $res->getStatusCode() === 200;
            
            if ($success) {
                $this->logger->info('Successfully revoked access token');
            } else {
                $this->logger->warning('Token revocation returned unexpected status', ['status' => $res->getStatusCode()]);
            }
            
            return $success;
        } catch (\GuzzleHttp\Exception\GuzzleException $e) {
            $this->logger->error('Failed to revoke token', ['error' => $e->getMessage()]);
            throw ApiException::fromResponse($e->getResponse() ?? null, 'Failed to revoke token: ' . $e->getMessage());
        }
    }
}