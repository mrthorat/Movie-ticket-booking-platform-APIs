<?php

namespace App\Http\Requests\MovieShow;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMovieShowRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->user()->hasRole('admin') || auth()->user()->hasRole('owner');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'movie_id' => "required|int|exists:movies, id",
            'theater_id' => "required|int|exists:theaters, id",
            'screen_id' => "required|int|exists:screens, id",
            'duration' => "int",
        ];
    }
}
