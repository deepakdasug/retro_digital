<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Slug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SlugController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:255']]);
        $query = trim($data['q'] ?? '');

        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        // Treat SQL wildcard characters as literal input, not search operators.
        $prefix = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query);

        return response()->json(
            Slug::whereRaw("slug LIKE ? ESCAPE '!'", [$prefix.'%'])
                ->orderBy('slug')
                ->limit(20)
                ->pluck('slug')
        );
    }
}
