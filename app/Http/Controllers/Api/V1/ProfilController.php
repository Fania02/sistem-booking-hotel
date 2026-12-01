<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfilRequest;
use App\Http\Requests\UbahPasswordRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Profil tamu yang sedang login: melihat & mengubah data diri, serta mengganti password.
 */
class ProfilController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->bentuk($request->user())]);
    }

    public function update(ProfilRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data): void {
            $user->update(['name' => $data['name']]);

            // Nama di data tamu ikut disamakan supaya tampil sama di reservasi & kuitansi.
            $user->tamu?->update([
                'nama' => $data['name'],
                'no_hp' => $data['no_hp'],
                'alamat' => $data['alamat'] ?? null,
            ]);
        });

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'data' => $this->bentuk($user->fresh()),
        ]);
    }

    public function ubahPassword(UbahPasswordRequest $request): JsonResponse
    {
        $request->user()->update(['password' => Hash::make($request->validated('password'))]);

        return response()->json(['message' => 'Password berhasil diganti.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function bentuk(User $user): array
    {
        $tamu = $user->tamu;

        return [
            'name' => $user->name,
            'email' => $user->email,
            'nik' => $tamu?->nik,
            'no_hp' => $tamu?->no_hp,
            'alamat' => $tamu?->alamat,
            'terdaftar_sejak' => $user->created_at?->toIso8601String(),
        ];
    }
}
