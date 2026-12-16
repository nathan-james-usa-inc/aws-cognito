<?php

namespace BluefynInternational\Cognito\Tests;

use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;
use Aws\Command;
use Aws\MockHandler;
use Aws\Result;
use BluefynInternational\Cognito\AwsCognitoClient;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\TestCase;

final class AwsCognitoClientTest extends TestCase
{
    private const USERNAME = 'user@example.com';
    private const CLIENT_ID = 'test-client';
    private const CLIENT_SECRET = 'test-secret';
    private const POOL_ID = 'us-east-1_testpool';

    private MockHandler $handler;
    private AwsCognitoClient $client;

    protected function setUp() : void
    {
        parent::setUp();

        $this->handler = new MockHandler();
        $sdk = new CognitoIdentityProviderClient([
            'region'                           => 'us-east-1',
            'version'                          => '2016-04-18',
            'credentials'                      => false,
            'handler'                          => $this->handler,
            'retries'                          => 0,
            'suppress_php_deprecation_warning' => true,
        ]);
        $this->client = new AwsCognitoClient($sdk, self::CLIENT_ID, self::CLIENT_SECRET, self::POOL_ID);
    }

    public function testLoginSendsCredentialsAndReturnsTokens() : void
    {
        $tokens = ['AccessToken' => 'access-token', 'RefreshToken' => 'refresh-token'];
        $this->handler->append(new Result(['AuthenticationResult' => $tokens]));

        $response = $this->client->authenticate(self::USERNAME, 'test-password');

        self::assertSame($tokens, $response['AuthenticationResult']);
        $this->assertOperation('AdminInitiateAuth', [
            'AuthFlow'       => 'ADMIN_NO_SRP_AUTH',
            'AuthParameters' => [
                'USERNAME'    => self::USERNAME,
                'PASSWORD'    => 'test-password',
                'SECRET_HASH' => $this->secretHash(),
            ],
            'ClientId'   => self::CLIENT_ID,
            'UserPoolId' => self::POOL_ID,
        ]);
    }

    public function testRefreshSendsOptionalParametersAndReturnsNewTokens() : void
    {
        $tokens = ['AccessToken' => 'new-access-token', 'IdToken' => 'new-id-token'];
        $this->handler->append(new Result(['AuthenticationResult' => $tokens]));

        $response = $this->client->adminInitiateAuthByToken(
            'refresh-token',
            'secret-hash',
            'device-key',
            ['source' => 'tests'],
        );

        self::assertSame($tokens, $response['AuthenticationResult']);
        $this->assertOperation('AdminInitiateAuth', [
            'AuthFlow'       => 'REFRESH_TOKEN_AUTH',
            'AuthParameters' => [
                'REFRESH_TOKEN' => 'refresh-token',
                'SECRET_HASH'   => 'secret-hash',
                'DEVICE_KEY'    => 'device-key',
            ],
            'ClientId'       => self::CLIENT_ID,
            'UserPoolId'     => self::POOL_ID,
            'ClientMetadata' => ['source' => 'tests'],
        ]);
    }

    public function testRefreshReturnsNullWhenCognitoRejectsTheToken() : void
    {
        $this->handler->append(new CognitoIdentityProviderException(
            'Refresh token was rejected',
            new Command('AdminInitiateAuth'),
            ['code' => 'NotAuthorizedException'],
        ));

        self::assertNull($this->client->adminInitiateAuthByToken('expired-token'));
        $this->assertOperation('AdminInitiateAuth', [
            'AuthFlow'       => 'REFRESH_TOKEN_AUTH',
            'AuthParameters' => ['REFRESH_TOKEN' => 'expired-token'],
            'ClientId'       => self::CLIENT_ID,
            'UserPoolId'     => self::POOL_ID,
        ]);
    }

    public function testSendResetLinkIncludesClientMetadata() : void
    {
        $this->handler->append(new Result());

        self::assertSame(Password::RESET_LINK_SENT, $this->client->sendResetLink(self::USERNAME, ['source' => 'tests']));
        $this->assertOperation('ForgotPassword', [
            'ClientId'       => self::CLIENT_ID,
            'ClientMetadata' => ['username' => self::USERNAME, 'source' => 'tests'],
            'SecretHash'     => $this->secretHash(),
            'Username'       => self::USERNAME,
        ]);
    }

    public function testResetPasswordSendsConfirmationCode() : void
    {
        $this->handler->append(new Result());

        self::assertSame(Password::PASSWORD_RESET, $this->client->resetPassword('123456', self::USERNAME, 'new-password'));
        $this->assertOperation('ConfirmForgotPassword', [
            'ClientId'         => self::CLIENT_ID,
            'ConfirmationCode' => '123456',
            'Password'         => 'new-password',
            'SecretHash'       => $this->secretHash(),
            'Username'         => self::USERNAME,
        ]);
    }

    public function testChangePasswordSendsOldAndNewPasswords() : void
    {
        $this->handler->append(new Result());

        self::assertTrue($this->client->changePassword('access-token', 'old-password', 'new-password'));
        $this->assertOperation('ChangePassword', [
            'AccessToken'      => 'access-token',
            'PreviousPassword' => 'old-password',
            'ProposedPassword' => 'new-password',
        ]);
    }

    public function testSendResetLinkReturnsInvalidUser() : void
    {
        $this->queueUserNotFound('ForgotPassword');

        self::assertSame(Password::INVALID_USER, $this->client->sendResetLink(self::USERNAME));
    }

    public function testResetPasswordReturnsInvalidUser() : void
    {
        $this->queueUserNotFound('ConfirmForgotPassword');

        self::assertSame(Password::INVALID_USER, $this->client->resetPassword('123456', self::USERNAME, 'new-password'));
    }

    public function testSetUserPasswordReturnsInvalidUser() : void
    {
        $this->queueUserNotFound('AdminSetUserPassword');

        self::assertSame(Password::INVALID_USER, $this->client->setUserPassword(self::USERNAME, 'new-password'));
    }

    public function testChangePasswordReturnsInvalidUser() : void
    {
        $this->queueUserNotFound('ChangePassword');

        self::assertSame(Password::INVALID_USER, $this->client->changePassword('access-token', 'old-password', 'new-password'));
    }

    public function testConfirmUserSignUpReturnsSuccess() : void
    {
        $this->handler->append(new Result());

        self::assertSame('success', $this->client->confirmUserSignUp(self::USERNAME, '123456'));
        $this->assertOperation('ConfirmSignUp', [
            'ClientId'         => self::CLIENT_ID,
            'SecretHash'       => $this->secretHash(),
            'Username'         => self::USERNAME,
            'ConfirmationCode' => '123456',
        ]);
    }

    public function testResendTokenReturnsSuccess() : void
    {
        $this->handler->append(new Result());

        self::assertSame('success', $this->client->resendToken(self::USERNAME));
        $this->assertOperation('ResendConfirmationCode', [
            'ClientId'   => self::CLIENT_ID,
            'SecretHash' => $this->secretHash(),
            'Username'   => self::USERNAME,
        ]);
    }

    private function queueUserNotFound(string $operation) : void
    {
        $this->handler->append(new CognitoIdentityProviderException(
            'User was not found',
            new Command($operation),
            ['code' => 'UserNotFoundException'],
        ));
    }

    private function assertOperation(string $name, array $parameters) : void
    {
        $command = $this->handler->getLastCommand();
        self::assertSame($name, $command->getName());

        $payload = array_filter($command->toArray(), static fn (string $key) : bool => ! str_starts_with($key, '@'), ARRAY_FILTER_USE_KEY);
        ksort($parameters);
        ksort($payload);
        self::assertSame($parameters, $payload);
    }

    private function secretHash() : string
    {
        return base64_encode(hash_hmac('sha256', self::USERNAME . self::CLIENT_ID, self::CLIENT_SECRET, true));
    }
}
