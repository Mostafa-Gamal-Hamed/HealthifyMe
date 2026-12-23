<?php

namespace App\Http\Requests;

use App\Models\Blog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BlogRequest extends FormRequest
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
        $slug = Rule::unique("blogs", "slug");
        if ($this->route("id") !== null) {
            $slug->ignore(Blog::findOrFail($this->route("id")));
        }

        return [
            "title" => "required|string|max:255",
            "slug"  => ["required", "string", "max:255", $slug],
            "image" => "nullable|image|mimes:png,jpg,jpeg,gif|max:5120",
            "desc"  => "required|string|max:50000"
        ];
    }
}
