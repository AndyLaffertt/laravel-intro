<?php

namespace App\Http\Requests;

class unionJornadaRequest extends ApiFormRequest
{
    public function rules(): array
    {

        return [
            'nombre' => ['required', 'string', 'max:100'],
            'codigoAcceso' => ['required', 'string', 'size:6', 'exists:jornada,codigoAcceso'],
        ];
    }

    public function messages()
    {
        return [
            'codigoAcceso.required' => 'El codigo de acceso es obligatorio',
            'nombre.required' => 'El nombre es obligatorio',
            'codigoAcceso.exists' => 'El codigo de acceso no corresponde a una jornada.',
        ];
    }
}
