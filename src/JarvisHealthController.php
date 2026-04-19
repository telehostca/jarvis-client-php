<?php

namespace TeleHost\Jarvis;

use Illuminate\Http\JsonResponse;

class JarvisHealthController
{
    public function __construct(protected JarvisManager $manager) {}

    public function __invoke(): JsonResponse
    {
        $payload = $this->manager->buildPayload();
        $status = $payload['status'] === 'down' ? 503 : 200;
        return response()->json($payload, $status);
    }
}
