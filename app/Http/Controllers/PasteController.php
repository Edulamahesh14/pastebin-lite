<?php

namespace App\Http\Controllers;

use App\Models\Paste;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB; // <-- Add this
class PasteController extends Controller
{
     public function healthz()
    {
        try {
            DB::connection()->getPdo();
            return response()->json(['ok' => true]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false], 500);
        }
    }
    private function nowMs(Request $request): int
    {
        if (env('TEST_MODE') === '1' && $request->header('x-test-now-ms')) {
            return (int) $request->header('x-test-now-ms');
        }

        return now()->valueOf();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'content' => 'required|string|min:1',
            'ttl_seconds' => 'nullable|integer|min:1',
            'max_views' => 'nullable|integer|min:1',
        ]);

        $expiresAt = null;
        $nowMs = $this->nowMs($request);

        if (isset($data['ttl_seconds'])) {
            $expiresAt = Carbon::createFromTimestampMs($nowMs)
                ->addSeconds($data['ttl_seconds']);
        }

        $paste = Paste::create([
            'id' => (string) Str::uuid(),
            'content' => $data['content'],
            'expires_at' => $expiresAt,
            'remaining_views' => $data['max_views'] ?? null,
        ]);

        return response()->json([
            'id' => $paste->id,
            'url' => url("/p/{$paste->id}")
        ]);
    }

     private function now(Request $request)
    {
        if (env('TEST_MODE') == 1 && $request->hasHeader('x-test-now-ms')) {
            return Carbon::createFromTimestampMs(
                (int) $request->header('x-test-now-ms')
            );
        }

        return Carbon::now();
    }

    /**
     * GET /api/pastes/{id}
     */
    public function show(Request $request, $id)
    {
        $paste = Paste::find($id);

        if (!$paste) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $now = $this->now($request);

        // Check TTL expiry
        if ($paste->expires_at && $now->greaterThan($paste->expires_at)) {
            return response()->json(['error' => 'Not found'], 404);
        }

        // Check view limit
        if ($paste->remaining_views !== null && $paste->remaining_views <= 0) {
            return response()->json(['error' => 'Not found'], 404);
        }

        // Decrement views safely
        if ($paste->remaining_views !== null) {
            $paste->decrement('remaining_views');
            $paste->refresh();
        }

        return response()->json([
            'content' => $paste->content,
            'remaining_views' => $paste->remaining_views,
            'expires_at' => $paste->expires_at?->toISOString(),
        ]);
    }

    /**
     * GET /p/{id}
     */
    public function view(Request $request, $id)
    {
        $paste = Paste::find($id);

        if (!$paste) {
            abort(404);
        }

        $now = $this->now($request);

        if ($paste->expires_at && $now->greaterThan($paste->expires_at)) {
            abort(404);
        }

        if ($paste->remaining_views !== null && $paste->remaining_views <= 0) {
            abort(404);
        }

        if ($paste->remaining_views !== null) {
            $paste->decrement('remaining_views');
        }

        // Safe rendering (escaped)
        return response(
            '<!DOCTYPE html>
            <html>
              <head>
                <meta charset="utf-8">
                <title>Paste</title>
              </head>
              <body>
                <pre>' . e($paste->content) . '</pre>
              </body>
            </html>',
            200,
            ['Content-Type' => 'text/html']
        );
    }
}
