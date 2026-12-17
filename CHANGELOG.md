# Changelog

## v1.0.0

### Breaking changes

- Require PHP `^8.1` and Laravel 9–13. Laravel 11–12 require PHP 8.2 or later, and Laravel 13 requires PHP 8.3 or later.
- Require AWS SDK for PHP `^3.0` and Guzzle `^7.4 || ^8.0`.
- To upgrade from `^0.9.7`, change the `bluefyn-international/aws-cognito` constraint to `^1.0` and update the application lockfile.

### Fixes

- Return `success` after successful sign-up confirmation and confirmation-code resend.
- Use the session guard's configured token keys and retain the refresh token when updating the session.
- Accept HTTP requests for password resets and pass arrays to Laravel's validation and redirect APIs.

### Development

- Add service-provider and guard tests across Laravel 9–13, plus client tests with mocked AWS SDK responses.
- Upgrade to PHP CS Fixer 3 and use CI to check formatting.
