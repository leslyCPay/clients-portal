<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CasesModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpClient\HttpClient;
use App\Jobs\NotifyCaseManager;

class FileUploadController extends Controller
{

    private $baseUrl;
    private $docsUrl;

    private $document_type;

    private $apiKeyDocs;

    public function __construct()
    {
        $this->baseUrl = config('api.base_url');
        $this->docsUrl = config('api.docs_url');
        $this->document_type = config('api.document_type');
        $this->apiKeyDocs = config('api.api_key_docs');
    }

    public function uploadFileClient(Request $request)
    {
         $request->validate([
            'file' => 'required|file|mimes:pdf,jpg,png,docx,zip|max:100000',
        ]);

        // Get the file
        $file = $request->file('file');
        $record_id = $request->input('record_id');
        $case_id = $request->input('case_id');

        $tokenResponse = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post($this->baseUrl . '/gettoken', []);

        // Check if the token request was successful
        if ($tokenResponse->failed()) {
            return response()->json(['error' => 'Failed to get token'], 404);
        }

        $token = $tokenResponse->json('data');

        $uploadResponse = Http::withOptions([
            'verify' => false, // Disable SSL verification
        ])->withHeaders([
            'x-api-key' => $this->apiKeyDocs,
            'x-token' => $token,
        ])->attach('filename', file_get_contents($file), $file->getClientOriginalName())
            ->post($this->docsUrl.'/api/documents/uploaddocument', [
                'document_type' => $this->document_type,
                'notes_title' => $file->getClientOriginalName(),
                'sourceModule' => 'Cases',
                'sourceRecord' => $record_id,
                'filelocationtype' => 'I',
                'relationOperation' => 'true',
            ]);

        if ($uploadResponse->successful()) {

            $detailCase = CasesModel::GetDataDetailsbyCaseId($case_id);
            if (!$detailCase) {
                return response()->json(['error' => 'Case not found'], 404);
            }

            $caseManager = (object)[
                'email' => $detailCase[0]['case_manager_email'],
                'name'  => $detailCase[0]['case_manager_name'],
                'phone' => $detailCase[0]['case_manager_phone'],
                'case_id' => $case_id,
                'files_name' => $file->getClientOriginalName(),
            ];

            if ($caseManager) {
                NotifyCaseManager::dispatch($caseManager)->onQueue('notifications');
            }

            return response()->json([
                'message' => 'File uploaded successfully!',
                'data' => $uploadResponse->json(),
            ]);
        } else {
            return response()->json([
                'message' => 'Failed to upload file to external API.',
                'error' => $uploadResponse->body(),
            ], 500);
        }
    }























}
