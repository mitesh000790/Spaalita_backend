<?php

namespace App\Http\Requests\User;

use App\Http\Middleware\VerifyRecaptcha;
use App\Http\Requests\ApiFormRequest;
use App\Support\Js;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Validation\Validator;

class ForgotPasswordRequest extends ApiFormRequest
{
    protected ?string $failureMessage = 'Email or userName is required';

    public function rules(): array
    {
        return [
            'g-recaptcha-response' => config('services.recaptcha.enabled', true) && ! VerifyRecaptcha::hasTestKey($this, 'forgot_password')
                ? ['required', 'string']
                : [],
        ];
    }

    protected function failurePayload(ValidatorContract $validator): array
    {
        $payload = parent::failurePayload($validator);

        if ($validator->errors()->has('g-recaptcha-response')) {
            $payload['message'] = 'reCAPTCHA token is required';
        }

        return $payload;
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! Js::truthy($this->input('email')) && ! Js::truthy($this->input('userName'))) {
                    $validator->errors()->add('email', $this->failureMessage);
                }
            },
        ];
    }
}
