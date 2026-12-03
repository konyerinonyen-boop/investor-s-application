<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController
{
   public function index(Request $request)
    {
        $documents = $request->user()
            ->documents()
            ->latest()
            ->paginate(min(max((int) $request->integer('per_page', 15), 1), 100));

        $documents->getCollection()->transform(
            fn (Document $document) => $this->formatDocument($document)
        );

        return response()->json([
            'success' => true,
            'data' => $documents,
        ]);
    }

    public function show(Request $request, int $documentId)
    {
        $document = $request->user()
            ->documents()
            ->findOrFail($documentId);

        return response()->json([
            'success' => true,
            'data' => $this->formatDocument($document),
        ]);
    }

    public function download(Request $request, int $documentId)
    {
        $document = $request->user()
            ->documents()
            ->findOrFail($documentId);

        $disk = Storage::disk('local');

        abort_unless(
            $disk->exists($document->storage_path),
            404,
            'Document file not found.'
        );

        return $disk->download(
            $document->storage_path,
            data_get($document->metadata, 'original_name', 'document'),
            [
                'Content-Type' => $document->mime_type
                    ?: 'application/octet-stream',
            ]
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'max:100'],
            'file' => [
                'required',
                'file',
                'max:10240',
                'mimes:pdf,jpg,jpeg,png,doc,docx',
            ],
        ]);

        $file = $validated['file'];

        $path = $file->store(
            'investor-documents/' . $request->user()->id,
            'local'
        );

        $document = $request->user()->documents()->create([
            'type' => $validated['type'],
            'storage_path' => $path,
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'metadata' => [
                'original_name' => $file->getClientOriginalName(),
            ],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Document uploaded successfully.',
            'data' => $this->formatDocument($document),
        ], 201);
    }

    private function formatDocument(Document $document): array
    {
        return [
            'id' => $document->id,
            'type' => $document->type,
            'mime_type' => $document->mime_type,
            'size_bytes' => $document->size_bytes,
            'status' => $document->status,
            'original_name' => data_get(
                $document->metadata,
                'original_name'
            ),
            'created_at' => $document->created_at,
            'updated_at' => $document->updated_at,
        ];
    }
}