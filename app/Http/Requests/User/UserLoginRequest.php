<?php

namespace App\Http\Requests\User;

use App\Http\Middleware\VerifyRecaptcha;
use App\Http\Requests\ApiFormRequest;
use App\Rules\Truthy;
use Illuminate\Contracts\Validation\Validator;

class UserLoginRequest extends ApiFormRequest
{
    protected ?string $failureMessage = 'Email and password are required';

    public function rules(): array
    {
        return [
            'email' => [new Truthy],
            'password' => [new Truthy],
            'g-recaptcha-response' => config('services.recaptcha.enabled', true) && ! VerifyRecaptcha::hasTestKey($this, 'user_login')
                ? ['required', 'string']
                : [],
        ];
    }

    protected function failurePayload(Validator $validator): array
    {
        $payload = parent::failurePayload($validator);

        if ($validator->errors()->has('g-recaptcha-response')) {
            $payload['message'] = 'reCAPTCHA token is required';
        }

        return $payload;
    }
}
