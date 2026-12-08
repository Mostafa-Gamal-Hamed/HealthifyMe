<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;

class DietInfoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'age' => 'required|integer',
            'weight' => 'required|numeric',
            'height' => 'required|numeric',
            'gender' => 'required|in:male,female',
            'activity_level' => 'required|in:low,moderate,high,professional',
            'workout_hours_per_week' => 'required|integer|min:0|max:168',
            'bodyFat'   => 'required|numeric|between:0,100',
            'bodyWater' => 'required|numeric|between:0,100',
            'target'    => 'required|in:weight loss,weight stabilization,weight gain,increased muscle',
            'diseases'  => 'required|string',
            'treatment' => 'required|string',
        ];
    }

    /**
     * Return an explicit rejection for invalid HTML form submissions.
     * Keep the normal JSON validation response and successful redirect unchanged.
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }

        $fields = $this->only(array_keys($this->rules()));
        $this->session()->now('_old_input', array_filter($fields, 'is_scalar'));

        $errors = (new ViewErrorBag())->put('default', $validator->errors());
        $response = response()->view('profile.edit', [
            'user' => $this->user(),
            'errors' => $errors,
        ], 422)->header('Cache-Control', 'no-store');

        throw new ValidationException($validator, $response);
    }

}
