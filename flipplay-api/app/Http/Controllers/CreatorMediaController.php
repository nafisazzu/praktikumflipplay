<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Creator Studio: CRUD konten + upload thumbnail.
 * Seluruh route dilindungi auth:api + role:creator (lihat routes/api.php).
 */
class CreatorMediaController extends Controller
{
    private const DISK = 'public';

    /**
     * GET /api/creator/media?search=&type=&per_page=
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
     * GET /api/creator/media/{media}
     * Berbeda dengan endpoint publik: creator boleh melihat daftar pengoleksi.
     */
    public function show(Media $media)
    {
        return new MediaResource($media->load('users')->loadCount('users'));
    }

    /**
     * POST /api/creator/media   (multipart/form-data bila ada thumbnail)
     */
    public function store(StoreMediaRequest $request)
    {
        $data = $request->safe()->except('thumbnail');

        if ($request->hasFile('thumbnail')) {
            // Nama file di-random oleh Laravel (hashName) -> tidak memakai nama dari client
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', self::DISK);
        }

        $media = Media::create($data);

        return (new MediaResource($media))
            ->additional(['message' => 'Konten berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * PATCH /api/creator/media/{media}
     * Untuk ganti thumbnail kirim POST + field _method=PATCH (multipart),
     * karena PHP tidak mem-parsing multipart pada method PATCH.
     */
    public function update(StoreMediaRequest $request, Media $media)
    {
        $data = $request->safe()->except('thumbnail');

        if ($request->hasFile('thumbnail')) {
            $newPath = $request->file('thumbnail')->store('thumbnails', self::DISK);

            // Hapus file lama setelah file baru berhasil disimpan
            if ($media->thumbnail_path) {
                Storage::disk(self::DISK)->delete($media->thumbnail_path);
            }
            $data['thumbnail_path'] = $newPath;
        }

        $media->update($data);

        return (new MediaResource($media->fresh()))
            ->additional(['message' => 'Konten berhasil diperbarui']);
    }

    /**
     * DELETE /api/creator/media/{media}
     * Baris pivot ikut terhapus (cascadeOnDelete) dan file thumbnail ikut dihapus dari disk.
     */
    public function destroy(Media $media)
    {
        if ($media->thumbnail_path) {
            Storage::disk(self::DISK)->delete($media->thumbnail_path);
        }

        $media->delete();

        return response()->json(['message' => 'Konten berhasil dihapus']);
    }
}
