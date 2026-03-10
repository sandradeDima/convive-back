<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Document;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    use ResolvesCondominium;

    /**
     * List all documents for the condominium.
     */
    public function index(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);
        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $documents = Document::where('condominium_id', $condominiumId)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => $documents->map(fn($d) => $this->formatDocument($d)),
        ]);
    }

    /**
     * Upload a new document.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:reglamento,acta,comunicado,financiero',
            'description' => 'nullable|string',
            'file' => 'required|file|mimes:pdf|max:10240', // max 10MB
        ]);

        $condominiumId = $this->getCondominiumId($request);
        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $file = $request->file('file');
        $path = $file->store('documents', 'public');

        $document = Document::create([
            'condominium_id' => $condominiumId,
            'uploaded_by' => $request->user()->id,
            'title' => $request->title,
            'type' => $request->type,
            'description' => $request->description,
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_type' => $file->getClientOriginalExtension(),
            'file_size' => $file->getSize(),
        ]);

        // Push notification: new document
        try {
            $pushService = new PushNotificationService();
            $pushService->sendToCondominium(
                $condominiumId,
                '📄 Nuevo documento',
                $document->title,
                ['type' => 'document']
            );
        } catch (\Exception $e) {}

        return response()->json([
            'message' => 'Documento subido exitosamente',
            'data' => $this->formatDocument($document),
        ], 201);
    }

    /**
     * Delete a document.
     */
    public function destroy(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);
        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $document = Document::where('condominium_id', $condominiumId)->findOrFail($id);

        // Delete file from storage
        if (Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();

        return response()->json(['message' => 'Documento eliminado exitosamente']);
    }

    private function formatDocument(Document $d): array
    {
        return [
            'id' => $d->id,
            'title' => $d->title,
            'type' => $d->type,
            'description' => $d->description ?? '',
            'file_name' => $d->file_name,
            'file_type' => $d->file_type,
            'file_size' => $d->formatted_size,
            'file_url' => asset('storage/' . $d->file_path),
            'created_at' => $d->created_at->toIso8601String(),
        ];
    }
}
