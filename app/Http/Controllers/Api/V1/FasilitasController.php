<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\KategoriFasilitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\FasilitasRequest;
use App\Http\Resources\FasilitasResource;
use App\Models\Fasilitas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class FasilitasController extends Controller
{
    /**
     * Daftar fasilitas. Filter opsional ?kategori=umum|kamar|makanan|layanan
     * (mis. ?kategori=umum untuk bagian "Fasilitas Hotel" di halaman depan).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['kategori' => ['nullable', Rule::enum(KategoriFasilitas::class)]]);

        return FasilitasResource::collection(
            Fasilitas::query()
                ->withCount('tipeKamar')
                ->when($request->filled('kategori'), fn ($q) => $q->where('kategori', $request->string('kategori')->toString()))
                ->orderBy('nama')
                ->get(),
        );
    }

    public function store(FasilitasRequest $request): JsonResponse
    {
        $fasilitas = Fasilitas::query()->create($request->validated());

        return (new FasilitasResource($fasilitas))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Bila diubah menjadi fasilitas hotel (umum), fasilitas dilepas dari semua tipe kamar.
     */
    public function update(FasilitasRequest $request, Fasilitas $fasilitas): FasilitasResource
    {
        $fasilitas->update($request->validated());

        if ($fasilitas->kategori === KategoriFasilitas::Umum) {
            $fasilitas->tipeKamar()->detach();
        }

        return new FasilitasResource($fasilitas);
    }

    /**
     * Menghapus fasilitas sekaligus melepasnya dari semua tipe kamar.
     */
    public function destroy(Fasilitas $fasilitas): JsonResponse
    {
        $fasilitas->tipeKamar()->detach();
        $fasilitas->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
