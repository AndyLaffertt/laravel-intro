<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

// informacion general de game hub, version y descripcion de la api
#[OA\Info(
    title: 'Game Hub API',
    version: '1.0.0',
    description: 'Documentación de la API REST de Game Hub'
)]
class ApiDocumentation {}
