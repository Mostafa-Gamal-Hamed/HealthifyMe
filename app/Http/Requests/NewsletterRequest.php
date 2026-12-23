<?php

namespace App\Http\Requests;

class NewsletterRequest extends EmailFormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email', 'max:255', 'unique:newsletters,email'],
        ];
    }

    protected function validationView(): string
    {
        return 'newsletter.subscribe';
    }
}
