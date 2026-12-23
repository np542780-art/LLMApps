<?php

namespace App\Http\Controllers;

use App\Models\AiPersona;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PersonaController extends Controller
{
    private function validationRules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'system_prompt' => 'required|string|max:5000',
            'default_model' => 'nullable|string|max:100',
            'temperature' => 'required|numeric|between:0,2',
            'top_p' => 'required|numeric|between:0,1',
            'num_ctx' => 'required|integer|min:512|max:32768',
            'max_tokens' => 'nullable|integer|min:1|max:8192',
            'is_default' => 'sometimes|boolean',
        ];
    }

    /**
     * Menampilkan daftar persona.
     */
    public function index(Request $request): View|JsonResponse
    {
        $personas = Auth::user()
            ->aiPersonas()
            ->latest()
            ->get();

        if ($request->expectsJson()) {
            return response()->json($personas);
        }

        return view('personas.index', compact('personas'));
    }

    /**
     * Menampilkan halaman tambah persona.
     */
    public function create(): View
    {
        return view('personas.create');
    }

    /**
     * Menyimpan persona baru.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate($this->validationRules());

        $persona = DB::transaction(function () use ($validated) {
            $user = Auth::user();
            $isDefault = $validated['is_default'] ?? false;

            if ($isDefault) {
                $user->aiPersonas()->update([
                    'is_default' => false,
                ]);
            }

            return $user->aiPersonas()->create(
                array_merge($validated, [
                    'is_default' => $isDefault,
                ])
            );
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'AI Persona berhasil dibuat.',
                'data' => $persona,
            ], 201);
        }

        return redirect()
            ->route('personas.index')
            ->with('success', 'AI Persona berhasil dibuat.');
    }

    /**
     * Menampilkan halaman edit persona.
     */
    public function edit(AiPersona $persona): View
    {
        $persona = Auth::user()
            ->aiPersonas()
            ->findOrFail($persona->id);

        return view('personas.edit', compact('persona'));
    }

    /**
     * Memperbarui persona.
     */
    public function update(
        Request $request,
        AiPersona $persona
    ): JsonResponse|RedirectResponse {
        $persona = Auth::user()
            ->aiPersonas()
            ->findOrFail($persona->id);

        $validated = $request->validate($this->validationRules());

        DB::transaction(function () use ($persona, $validated) {
            $user = Auth::user();
            $isDefault = $validated['is_default'] ?? false;

            if ($isDefault) {
                $user->aiPersonas()
                    ->where('id', '!=', $persona->id)
                    ->update(['is_default' => false]);
            }

            $persona->update(array_merge($validated, [
                'is_default' => $isDefault,
            ]));
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'AI Persona berhasil diperbarui.',
                'data' => $persona->fresh(),
            ]);
        }

        return redirect()
            ->route('personas.index')
            ->with('success', 'AI Persona berhasil diperbarui.');
    }

    /**
     * Menghapus persona.
     */
    public function destroy(
        Request $request,
        AiPersona $persona
    ): JsonResponse|RedirectResponse {
        $persona = Auth::user()
            ->aiPersonas()
            ->findOrFail($persona->id);

        $persona->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'AI Persona berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('personas.index')
            ->with('success', 'AI Persona berhasil dihapus.');
    }
}
