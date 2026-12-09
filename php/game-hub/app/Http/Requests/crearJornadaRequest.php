<?php

namespace App\Http\Requests;

class crearJornadaRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'fecha' => ['nullable', 'date'],
        ];
    }

    public function messages()
    {
        return [
            'nombre.required' => 'El nombre es obligatorio',
            'fecha.date' => 'La fecha debe ser una fecha válida',
        ];
    }
}
