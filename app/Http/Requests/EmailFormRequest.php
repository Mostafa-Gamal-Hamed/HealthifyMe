<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;

abstract class EmailFormRequest extends FormRequest
{
    abstract public function rules(): array;

    abstract protected function validationView(): string;

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson() || ! $validator->errors()->has('email')) {
            parent::failedValidation($validator);
        }

        // Keep only the form fields for this render, never the whole request.
        $fields = $this->only(array_keys($this->rules()));
        $this->session()->now('_old_input', array_filter($fields, 'is_scalar'));

        $response = response()->view($this->validationView(), [
            'user' => $this->user(),
            'errors' => (new ViewErrorBag())->put('default', $validator->errors()),
        ], 422)->header('Cache-Control', 'no-store');

        throw new ValidationException($validator, $response);
    }
}
