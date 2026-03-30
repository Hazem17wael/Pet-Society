<?php

namespace App\Http\Requests;

use App\Models\Pets;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class TinderLikeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        $likerPet = Pets::find($this->input('liker_id'));
        if (!$likerPet) {
            return false;
        }

        return (int) $likerPet->owner_id === (int) $user->id;
    }

    public function rules(): array
    {
        return [
            'liker_id' => 'required|integer|exists:pets,id',
            'liked_id' => 'required|integer|exists:pets,id',
        ];
    }
}

