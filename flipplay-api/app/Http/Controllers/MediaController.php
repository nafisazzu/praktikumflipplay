<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;

/**
 * Endpoint PUBLIK (read-only): siapa pun boleh melihat katalog tanpa login.
 * Operasi tulis ada di Creator Studio (CreatorMediaController).
 */
class MediaController extends Controller
{
    /**
     * GET /api/media
     * Query opsional: ?search=judul &type=anime &per_page=10
     */
    public function index(Request $request)
    {
        $media = Media::search($request->query('search'))
            ->ofType($request->query('type'))
            ->withCount('users')
            ->latest()
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /**
     * GET /api/media/{media}
     * Hanya jumlah pengoleksi; daftar nama pengoleksi tidak dibuka ke publik.
     */
    public function show(Media $media)
    {
        return new MediaResource($media->loadCount('users'));
    }
}
