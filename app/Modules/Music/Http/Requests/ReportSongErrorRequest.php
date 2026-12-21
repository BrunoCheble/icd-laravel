<?php

namespace App\Modules\Music\Http\Requests;

use App\Modules\Music\Services\ReportSongErrorService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportSongErrorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kind'   => ['required', Rule::in(array_keys(ReportSongErrorService::KINDS))],
            'note'   => ['nullable', 'string', 'max:500'],
            'author' => ['nullable', 'string', 'max:60'],
            // Where the player was: block, line (lyrics) and the chord asked.
            'block'  => ['nullable', 'string', 'max:60'],
            'line'   => ['nullable', 'string', 'max:200'],
            'chord'  => ['nullable', 'string', 'max:30'],
        ];
    }
}
