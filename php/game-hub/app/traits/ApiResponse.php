<?php

namespace App\traits;

trait ApiResponse
{
    public function successResponse($data = null, $message = 'ok', $status = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'status' => $status,
        ], $status);
    }

    // error 400: la peticion tiene un formato incorrecto o datos invalidos
    public function errorResponse($data = null, $message = 'error', $status = 400)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
            'status' => $status,
        ], $status);
    }
}
