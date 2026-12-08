<?php

namespace App\Http\Requests;

class unionJornadaRequest extends ApiFormRequest
{
    public function rules(): array
    {

        return [
            'codigoAcceso' => ['required', 'string', 'max:10'],
        ];
    }

    public function messages()
    {
        return [
            'codigoAcceso.required' => 'El codigo de acceso es obligatorio',
        ];
    }
}
