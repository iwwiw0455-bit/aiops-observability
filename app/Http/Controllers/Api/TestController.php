<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ValidatePayloadRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    public function normal(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'message' => 'Normal response',
        ], 200);
    }

    public function slow(Request $request): JsonResponse
    {
        if ($request->boolean('hard')) {
            sleep(rand(5, 7));
        } else {
            usleep(rand(700, 1500) * 1000);
        }

        return response()->json([
            'status' => 'ok',
            'message' => $request->boolean('hard') ? 'Hard slow response' : 'Slow response',
        ], 200);
    }

    public function error(): JsonResponse
    {
        throw new \RuntimeException('Simulated system error');
    }

    public function random(Request $request): JsonResponse
    {
        $rand = rand(1, 4);

        return match ($rand) {
            1 => $this->normal(),
            2 => $this->slow($request),
            3 => $this->db($request),
            default => $this->error(),
        };
    }

    public function db(Request $request): JsonResponse
    {
        if ($request->boolean('fail')) {
            DB::table('wrong_demo_users_table')->count();
        }

        $count = DB::table('demo_users')->count();

        return response()->json([
            'status' => 'ok',
            'message' => 'Database query success',
            'count' => $count,
        ], 200);
    }

    public function validatePayload(ValidatePayloadRequest $request): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'message' => 'Payload valid',
            'data' => $request->validated(),
        ], 200);
    }
}