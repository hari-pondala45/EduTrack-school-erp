<?php

namespace App\Http\Controllers;

use App\Services\AiSchoolAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    public function __construct(
        private readonly AiSchoolAssistantService $assistantService,
    ) {}

    public function query(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'max:500'],
        ]);

        $result = $this->assistantService->answerQuery(
            user: $request->user(),
            queryText: (string) $validated['query'],
        );

        return response()->json($result);
    }
}
