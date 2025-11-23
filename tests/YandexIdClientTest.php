<?php
namespace Tigusigalpa\YandexID\Tests;

use PHPUnit\Framework\TestCase;
use Tigusigalpa\YandexID\YandexIdClient;
use Tigusigalpa\YandexID\Dto\TokenResponse;
use Tigusigalpa\YandexID\Dto\UserInfo;
use Tigusigalpa\YandexID\Exceptions\InvalidRequestException;
use Tigusigalpa\YandexID\Exceptions\InvalidStateException;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Psr\Log\NullLogger;

class YandexIdClientTest extends TestCase
{
    private YandexIdClient $client;
    private string $clientId = 'test_client_id';
    private string $clientSecret = 'test_client_secret';
    private string $redirectUri = 'https://test.app/callback';

    protected function setUp(): void
    {
        $this->client = new YandexIdClient(
            $this->clientId,
            $this->clientSecret,
            $this->redirectUri,
            'login:email login:info',
            false,
            'https://oauth.yandex.ru',
            'https://login.yandex.ru/info',
            'OAuth',
            null,
            new NullLogger()
        );
    }

    public function testConstructorThrowsExceptionOnEmptyClientId()
    {
        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('Required parameter \'client_id\' is missing or empty');
        
        new YandexIdClient('', $this->clientSecret);
    }

    public function testConstructorThrowsExceptionOnEmptyClientSecret()
    {
        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('Required parameter \'client_secret\' is missing or empty');
        
        new YandexIdClient($this->clientId, '');
    }

    public function testConstructorThrowsExceptionOnInvalidAuthBase()
    {
        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('Parameter \'auth_base\' is invalid: must be a valid URL');
        
        new YandexIdClient($this->clientId, $this->clientSecret, null, '', false, 'invalid-url');
    }

    public function testAuthUrlGeneration()
    {
        $state = 'test_state_123';
        $url = $this->client->authUrl($state);
        
        $this->assertStringContainsString('response_type=code', $url);
        $this->assertStringContainsString('client_id=' . $this->clientId, $url);
        $this->assertStringContainsString('redirect_uri=' . urlencode($this->redirectUri), $url);
        $this->assertStringContainsString('scope=login%3Aemail+login%3Ainfo', $url);
        $this->assertStringContainsString('state=' . $state, $url);
    }

    public function testAuthUrlWithPkce()
    {
        $result = $this->client->authUrlWithPkce();
        
        $this->assertArrayHasKey('url', $result);
        $this->assertArrayHasKey('state', $result);
        $this->assertArrayHasKey('verifier', $result);
        $this->assertArrayHasKey('challenge', $result);
        $this->assertArrayHasKey('method', $result);
        
        $this->assertEquals('S256', $result['method']);
        $this->assertNotEmpty($result['state']);
        $this->assertNotEmpty($result['verifier']);
        $this->assertNotEmpty($result['challenge']);
        $this->assertStringContainsString('code_challenge=', $result['url']);
        $this->assertStringContainsString('code_challenge_method=S256', $result['url']);
    }

    public function testGenerateState()
    {
        $state1 = $this->client->generateState();
        $state2 = $this->client->generateState();
        
        $this->assertNotEmpty($state1);
        $this->assertNotEmpty($state2);
        $this->assertNotEquals($state1, $state2);
    }

    public function testValidateStateSuccess()
    {
        $state = $this->client->generateState();
        $this->assertTrue($this->client->validateState($state, $state));
    }

    public function testValidateStateFailure()
    {
        $this->expectException(InvalidStateException::class);
        $this->client->validateState('invalid_state', 'expected_state');
    }

    public function testExchangeCodeSuccess()
    {
        $mockResponse = [
            'access_token' => 'test_access_token',
            'token_type' => 'bearer',
            'refresh_token' => 'test_refresh_token',
            'expires_in' => 3600
        ];

        $mock = new MockHandler([
            new Response(200, [], json_encode($mockResponse))
        ]);

        $handlerStack = HandlerStack::create($mock);
        $httpClient = new Client(['handler' => $handlerStack]);

        $client = new YandexIdClient(
            $this->clientId,
            $this->clientSecret,
            $this->redirectUri,
            '',
            false,
            'https://oauth.yandex.ru',
            'https://login.yandex.ru/info',
            'OAuth',
            $httpClient,
            new NullLogger()
        );

        $tokenResponse = $client->exchangeCode('test_code');

        $this->assertInstanceOf(TokenResponse::class, $tokenResponse);
        $this->assertEquals('test_access_token', $tokenResponse->accessToken);
        $this->assertEquals('bearer', $tokenResponse->tokenType);
        $this->assertEquals('test_refresh_token', $tokenResponse->refreshToken);
        $this->assertEquals(3600, $tokenResponse->expiresIn);
        $this->assertTrue($tokenResponse->isValid());
    }

    public function testExchangeCodeThrowsExceptionOnEmptyCode()
    {
        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('Required parameter \'code\' is missing or empty');
        
        $this->client->exchangeCode('');
    }

    public function testGetUserInfoSuccess()
    {
        $mockResponse = [
            'id' => '123456789',
            'login' => 'testuser',
            'first_name' => 'Test',
            'last_name' => 'User',
            'display_name' => 'Test User',
            'email' => 'test@example.com',
            'default_avatar_id' => '123456'
        ];

        $mock = new MockHandler([
            new Response(200, [], json_encode($mockResponse))
        ]);

        $handlerStack = HandlerStack::create($mock);
        $httpClient = new Client(['handler' => $handlerStack]);

        $client = new YandexIdClient(
            $this->clientId,
            $this->clientSecret,
            $this->redirectUri,
            '',
            false,
            'https://oauth.yandex.ru',
            'https://login.yandex.ru/info',
            'OAuth',
            $httpClient,
            new NullLogger()
        );

        $userInfo = $client->getUserInfo('test_access_token');

        $this->assertInstanceOf(UserInfo::class, $userInfo);
        $this->assertEquals('123456789', $userInfo->id);
        $this->assertEquals('testuser', $userInfo->login);
        $this->assertEquals('Test', $userInfo->firstName);
        $this->assertEquals('User', $userInfo->lastName);
        $this->assertEquals('Test User', $userInfo->getDisplayName());
        $this->assertEquals('test@example.com', $userInfo->getPrimaryEmail());
        $this->assertTrue($userInfo->hasAvatar());
    }

    public function testGetUserInfoThrowsExceptionOnEmptyAccessToken()
    {
        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('Required parameter \'access_token\' is missing or empty');
        
        $this->client->getUserInfo('');
    }

    public function testRevokeTokenSuccess()
    {
        $mock = new MockHandler([
            new Response(200, [], 'OK')
        ]);

        $handlerStack = HandlerStack::create($mock);
        $httpClient = new Client(['handler' => $handlerStack]);

        $client = new YandexIdClient(
            $this->clientId,
            $this->clientSecret,
            $this->redirectUri,
            '',
            false,
            'https://oauth.yandex.ru',
            'https://login.yandex.ru/info',
            'OAuth',
            $httpClient,
            new NullLogger()
        );

        $result = $client->revokeToken('test_access_token');
        $this->assertTrue($result);
    }

    public function testRevokeTokenThrowsExceptionOnEmptyAccessToken()
    {
        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('Required parameter \'access_token\' is missing or empty');
        
        $this->client->revokeToken('');
    }
}
