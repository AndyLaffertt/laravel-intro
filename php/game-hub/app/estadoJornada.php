<?php

namespace App;

enum estadoJornada: string
{
    case INICIADA = 'INICIADA';
    case SELECCION = 'SELECCION';
    case EQUIPOS = 'EQUIPOS';
    case EN_CURSO = 'EN_CURSO';
    case FINALIZADA = 'FINALIZADA';
}
