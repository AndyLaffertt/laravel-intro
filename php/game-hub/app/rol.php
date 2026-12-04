<?php

namespace App;

enum rol: string // especificar tipo
{
    case ORGANIZADOR = 'ORGANIZADOR';
    case PARTICIPANTE = 'PARTICIPANTE';
    case ESPECTADOR = 'ESPECTADOR';
}
