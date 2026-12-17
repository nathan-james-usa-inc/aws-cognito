<?php

namespace NathanJamesUsaInc\Cognito\Tests;

use Aws\Result;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use NathanJamesUsaInc\Cognito\Auth\ResetsPasswords;
use NathanJamesUsaInc\Cognito\Auth\SendsPasswordResetEmails;
use NathanJamesUsaInc\Cognito\Auth\VerifiesEmails;
use NathanJamesUsaInc\Cognito\AwsCognito;
use NathanJamesUsaInc\Cognito\AwsCognitoClaim;
use NathanJamesUsaInc\Cognito\AwsCognitoClient;
use NathanJamesUsaInc\Cognito\Guards\CognitoSessionGuard;
use NathanJamesUsaInc\Cognito\Guards\CognitoTokenGuard;
use NathanJamesUsaInc\Cognito\Providers\AwsCognitoServiceProvider;
use Orchestra\Testbench\TestCase;

final class AwsCognitoServiceProviderTest extends TestCase
{
    protected function getPackageProviders($app) : array
    {
        return [AwsCognitoServiceProvider::class];
    }

    protected function defineEnvironment($app) : void
    {
        $app['config']->set([
            'auth.guards.web'           => ['driver' => 'cognito-session', 'provider' => 'users'],
            'auth.guards.api'           => ['driver' => 'cognito-token', 'provider' => 'users'],
            'session.driver'            => 'array',
            'cognito.app_client_id'     => 'test-client',
            'cognito.app_client_secret' => 'test-secret',
            'cognito.user_pool_id'      => 'us-east-1_testpool',
            'cognito.region'            => 'us-east-1',
            'cognito.credentials'       => ['key' => 'test-key', 'secret' => 'test-secret'],
            'cognito.storage_provider'  => 'array',
        ]);
    }

    public function testProviderRegistersBothCognitoGuards() : void
    {
        self::assertInstanceOf(AwsCognitoServiceProvider::class, $this->app->getProvider(AwsCognitoServiceProvider::class));
        self::assertInstanceOf(AwsCognitoClient::class, $this->app->make(AwsCognitoClient::class));
        self::assertSame($this->app->make('nathanjamesusainc.aws.cognito'), $this->app->make(AwsCognito::class));

        $sessionGuard = Auth::guard('web');
        $tokenGuard = Auth::guard('api');

        self::assertInstanceOf(CognitoSessionGuard::class, $sessionGuard);
        self::assertInstanceOf(StatefulGuard::class, $sessionGuard);
        self::assertInstanceOf(CognitoTokenGuard::class, $tokenGuard);
        self::assertInstanceOf(Guard::class, $tokenGuard);
        self::assertSame($this->app['session.store'], $sessionGuard->getSession());
        self::assertNull($tokenGuard->user());

        $request = Request::create('/next-request');
        $this->app->instance('request', $request);

        self::assertSame($request, $sessionGuard->getRequest());
    }

    public function testTokenGuardReturnsTheCognitoClaimAfterLogin() : void
    {
        $credentials = ['email' => 'user@example.com', 'password' => 'test-password'];
        $user = new User();
        $user->id = 42;
        $provider = $this->createMock(UserProvider::class);
        $provider->expects(self::once())->method('retrieveByCredentials')->with($credentials)->willReturn($user);
        $client = $this->createMock(AwsCognitoClient::class);
        $client->expects(self::once())
            ->method('authenticate')
            ->with('user@example.com', 'test-password')
            ->willReturn(new Result([
                'AuthenticationResult' => ['AccessToken' => 'header.payload.signature', 'ExpiresIn' => 3600],
            ]));
        $this->app->instance(AwsCognitoClient::class, $client);
        $guard = Auth::guard('api');
        $guard->setProvider($provider);

        $claim = $guard->attempt($credentials);

        self::assertInstanceOf(AwsCognitoClaim::class, $claim);
        self::assertSame($user, $guard->user());
        self::assertSame($user, $guard->lastAttempted);
    }

    public function testSessionGuardRefreshesTokensFromItsSessionStore() : void
    {
        $client = $this->createMock(AwsCognitoClient::class);
        $client->expects(self::once())
            ->method('adminInitiateAuthByToken')
            ->with('saved-refresh-token', null, null, null)
            ->willReturn(new Result([
                'AuthenticationResult' => ['AccessToken' => 'new-access-token', 'IdToken' => 'new-id-token'],
            ]));
        $this->app->instance(AwsCognitoClient::class, $client);

        $guard = Auth::guard('web');
        $session = $guard->getSession();
        $refreshKey = config('cognito.session_refresh_token_key');

        self::assertNull($guard->refreshToken());
        $session->put($refreshKey, 'saved-refresh-token');

        self::assertSame('saved-refresh-token', $guard->refreshToken());
        self::assertSame('saved-refresh-token', $session->get($refreshKey));
        self::assertSame('new-access-token', $session->get(config('cognito.session_access_token_key')));
        self::assertSame('new-id-token', $session->get(config('cognito.session_id_token_key')));
    }

    public function testResetLinkErrorFlashesTheSubmittedEmail() : void
    {
        $client = $this->createMock(AwsCognitoClient::class);
        $client->expects(self::once())->method('sendResetLink')->with('user@example.com')->willReturn(Password::INVALID_USER);
        $this->app->instance(AwsCognitoClient::class, $client);
        $controller = new class() {
            use SendsPasswordResetEmails;
        };

        $response = $controller->sendResetLinkEmail(new Collection(['email' => 'user@example.com']));

        self::assertTrue($response->isRedirect());
        self::assertSame('user@example.com', $this->app['session.store']->getOldInput('email'));
    }

    public function testEmailVerificationValidatesTheSubmittedCollection() : void
    {
        $controller = new class() {
            use VerifiesEmails;
        };

        $this->expectException(ValidationException::class);
        $controller->verify(new Collection(['email' => 'user@example.com']));
    }

    public function testPasswordResetAcceptsAnHttpRequest() : void
    {
        $client = $this->createMock(AwsCognitoClient::class);
        $client->expects(self::once())
            ->method('getUser')
            ->with('user@example.com')
            ->willReturn(new Result(['UserStatus' => 'CONFIRMED']));
        $client->expects(self::once())
            ->method('resetPassword')
            ->with('123456', 'user@example.com', 'new-password')
            ->willReturn(Password::PASSWORD_RESET);
        $this->app->instance(AwsCognitoClient::class, $client);
        $controller = new class() {
            use ResetsPasswords;
        };
        $request = Request::create('/reset', 'POST', [
            'email'                 => 'user@example.com',
            'token'                 => '123456',
            'password'              => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        self::assertSame(Password::PASSWORD_RESET, $controller->reset($request));
    }
}
