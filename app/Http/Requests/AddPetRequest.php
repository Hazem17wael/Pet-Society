<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddPetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|max:255',
            'birth_date' => 'required|date',
            // `file` is stored in `file_path` as PDF.
            'file' => 'required|mimes:pdf',
            // `image` is stored in `image_path` as an image.
            'image' => 'required|mimes:jpeg,jpg,png,gif',
            'breed' => 'required|string',
            'gender' => 'required|string',
        ];
    }
}

