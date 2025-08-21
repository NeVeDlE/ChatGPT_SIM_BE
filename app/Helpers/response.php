<?php


use Illuminate\Http\JsonResponse;

if (!function_exists('jsonResponse')) {
    function jsonResponse($data, $status = 200, $message = null): JsonResponse
    {
        $status = is_int($status) ? $status : 500;
        $response = [
            'status' => $status,
            'data' => $data,
            'message' => $message
        ];

        return response()->json($response, $status);
    }
}

if (!function_exists('errorResponse')) {
    function errorResponse($message, $status = 500): JsonResponse
    {
        return jsonResponse(null, $status, $message);
    }
}

if (!function_exists('paginatedResponse')) {
    function paginatedResponse($data, $status = 200, $message = null): JsonResponse
    {
        $response = [
            'status' => $status,
            'data' => $data->items(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
                'next_page_url' => $data->nextPageUrl(),
                'prev_page_url' => $data->previousPageUrl()
            ],
            'message' => $message
        ];

        return response()->json($response, $status);
    }
}
