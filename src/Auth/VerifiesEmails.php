<?php

/*
 * This file is part of AWS Cognito Auth solution.
 *
 * (c) EllaiSys <support@ellaisys.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BluefynInternational\Cognito\Auth;

use BluefynInternational\Cognito\AwsCognitoClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;

trait VerifiesEmails
{
    /**
     * @param Collection $request
     *
     * @return mixed
     */
    public function verify(Collection $request)
    {
        Validator::make($request->all(), [
            'email'             => 'required|email',
            'confirmation_code' => 'required|numeric',
        ])->validate();

        $response = app()->make(AwsCognitoClient::class)->confirmUserSignUp($request['email'], $request['confirmation_code']);

        if ($response == 'validation.invalid_user') {
            return redirect()->back()
                ->withInput($request->only('email')->all())
                ->withErrors(['email' => 'cognito.validation.invalid_user']);
        }

        if ($response == 'validation.invalid_token') {
            return redirect()->back()
                ->withInput($request->only('email')->all())
                ->withErrors(['confirmation_code' => 'cognito.validation.invalid_token']);
        }

        if ($response == 'validation.exceeded') {
            return redirect()->back()
                ->withInput($request->only('email')->all())
                ->withErrors(['confirmation_code' => 'cognito.validation.exceeded']);
        }

        if ($response == 'validation.confirmed') {
            return redirect($this->redirectPath())->with('verified', true);
        }

        return redirect($this->redirectPath())->with('verified', true);
    }


    /**
     * @param Collection $request
     *
     * @return mixed
     */
    public function resend(Collection $request)
    {
        $response = app()->make(AwsCognitoClient::class)->resendToken($request->email);

        if ($response == 'validation.invalid_user') {
            return response()->json(['error' => 'cognito.validation.invalid_user'], 400);
        }

        if ($response == 'validation.exceeded') {
            return response()->json(['error' => 'cognito.validation.exceeded'], 400);
        }

        if ($response == 'validation.confirmed') {
            return response()->json(['error' => 'cognito.validation.confirmed'], 400);
        }

        return response()->json(['success' => 'true']);
    }
}
