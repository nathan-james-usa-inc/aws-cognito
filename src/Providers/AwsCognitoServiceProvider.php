<?php

/*
 * This file is part of AWS Cognito Auth solution.
 *
 * (c) EllaiSys <support@ellaisys.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace NathanJamesUsaInc\Cognito\Providers;

use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use NathanJamesUsaInc\Cognito\AwsCognito;
use NathanJamesUsaInc\Cognito\AwsCognitoClient;
use NathanJamesUsaInc\Cognito\AwsCognitoManager;
use NathanJamesUsaInc\Cognito\Guards\CognitoSessionGuard;
use NathanJamesUsaInc\Cognito\Guards\CognitoTokenGuard;
use NathanJamesUsaInc\Cognito\Http\Parser\AuthHeaders;
use NathanJamesUsaInc\Cognito\Http\Parser\Parser;

/**
 * Class AwsCognitoServiceProvider.
 */
class AwsCognitoServiceProvider extends ServiceProvider
{
    /**
     * Register the application services.
     *
     * @return void
     */
    public function register()
    {
        //Register Alias
        $this->registerAliases();
    }

    public function boot()
    {
        //Configuration path
        $path = realpath(__DIR__ . '/../../config/config.php');

        //Publish config
        $this->publishes([
            $path => config_path('cognito.php'),
        ], 'config');

        //Register configuration
        $this->mergeConfigFrom($path, 'cognito');

        // Laravel 9 requires a manual call. This provider also owns register() on Laravel 10+.
        $this->registerPolicies();

        //Register facades
        $this->registerCognitoFacades();

        //Set Singleton Class
        $this->registerCognitoProvider();

        //Set Guards
        $this->extendWebAuthGuard();
        $this->extendApiAuthGuard();
    }


    /**
     * Bind some aliases.
     *
     * @return void
     */
    protected function registerAliases()
    {
        $this->app->alias('nathanjamesusainc.aws.cognito', AwsCognito::class);
    }


    /**
     * Register Cognito Facades.
     *
     * @return void
     */
    protected function registerCognitoFacades()
    {
        //Request Parser
        $this->app->singleton('nathanjamesusainc.aws.cognito.parser', function (Application $app) {
            $parser = new Parser(
                $app['request'],
                [
                    new AuthHeaders(),
                    // new QueryString,
                    // new InputSource,
                    // new RouteParams,
                    // new Cookies($this->config('decrypt_cookies')),
                ],
            );

            $app->refresh('request', $parser, 'setRequest');

            return $parser;
        });

        //Storage Provider
        $this->app->singleton('nathanjamesusainc.aws.cognito.provider.storage', function (Application $app) {
            return new StorageProvider(
                config('cognito.storage_provider'),
            );
        });

        //Aws Cognito Manager
        $this->app->singleton('nathanjamesusainc.aws.cognito.manager', function (Application $app) {
            return new AwsCognitoManager(
                $app['nathanjamesusainc.aws.cognito.provider.storage'],
            );
        });

        $this->app->singleton('nathanjamesusainc.aws.cognito', function (Application $app, array $config) {
            return new AwsCognito(
                $app['nathanjamesusainc.aws.cognito.manager'],
                $app['nathanjamesusainc.aws.cognito.parser'],
            );
        });
    }


    /**
     * Register Cognito Provider.
     *
     * @return void
     */
    protected function registerCognitoProvider()
    {
        $this->app->singleton(AwsCognitoClient::class, function (Application $app) {
            $aws_config = [
                'region'  => config('cognito.region'),
                'version' => config('cognito.version'),
            ];

            //Set AWS Credentials
            $credentials = config('cognito.credentials');

            if (! empty($credentials['key']) && ! empty($credentials['secret'])) {
                $aws_config['credentials'] = Arr::only($credentials, ['key', 'secret', 'token']);
            }

            return new AwsCognitoClient(
                new CognitoIdentityProviderClient($aws_config),
                config('cognito.app_client_id'),
                config('cognito.app_client_secret'),
                config('cognito.user_pool_id'),
            );
        });
    }


    /**
     * Extend Cognito Web/Session Auth.
     *
     * @return void
     */
    protected function extendWebAuthGuard()
    {
        Auth::extend('cognito-session', static function (Application $app, $name, array $config) {
            $guard = new CognitoSessionGuard(
                $name,
                $app->make(AwsCognitoClient::class),
                $app['auth']->createUserProvider($config['provider']),
                $app['session.store'],
                $app['request'],
            );

            $guard->setCookieJar($app['cookie']);
            $guard->setDispatcher($app['events']);
            $guard->setRequest($app->refresh('request', $guard, 'setRequest'));

            return $guard;
        });
    }


    /**
     * Extend Cognito Api Auth.
     *
     * @return void
     */
    protected function extendApiAuthGuard()
    {
        Auth::extend('cognito-token', static function (Application $app, $name, array $config) {
            $guard = new CognitoTokenGuard(
                $app['nathanjamesusainc.aws.cognito'],
                $app->make(AwsCognitoClient::class),
                $app['request'],
                $app['auth']->createUserProvider($config['provider']),
            );

            $guard->setRequest($app->refresh('request', $guard, 'setRequest'));

            return $guard;
        });
    }
}
