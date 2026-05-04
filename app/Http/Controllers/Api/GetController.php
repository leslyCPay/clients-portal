<?php

namespace App\Http\Controllers\Api;

use App\Class\General;
use App\Helpers\StageHelper;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Logic\PmcTestLogic;
use App\Models\CasesModel;
use App\Models\InsuredsModel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\MimeTypes;
use Illuminate\Support\Facades\Storage;
//use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
//use Symfony\Component\HttpClient\HttpClient;


class GetController extends Controller
{
    private $baseUrl;
    private $docsUrl;
    private $apiKeyDocs;

    private $folderType;

    private $document_type;




    public function __construct()
    {
        $this->baseUrl = config('api.base_url');
        $this->docsUrl = config('api.docs_url');
        $this->apiKeyDocs = config('api.api_key_docs');
        $this->folderType = config('api.api_folder_type');
        $this->document_type = config('api.document_type');
    }

    /**
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ClientExceptionInterface
     */
    public function getInsuredData($email){

        // Retrieve insured IDs
        $response = InsuredsModel::GetInsuredIdsByEmail($email);

        // Extract IDs into an array
        $ids = collect($response)->pluck('insuredsid')->toArray();

        return response()->json($ids);

    }

    /**
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ClientExceptionInterface
     */
    public function getCases(Request $request)
    {

        $request->validate([
            'email' => 'required|email'
        ]);

        $email = $request->email;
        $insuredIds = GetController::getInsuredData($email);
        $idarray = json_decode($insuredIds->getContent(), true);

        if (empty($idarray)) {
            return response()->json([], 200);
        }

        $cases = [];
        foreach ($idarray as $key => $insuredId) {
            if (is_numeric($insuredId)) {
                $insuredCases = InsuredsModel::GetDataCasesByIds($insuredId);
                if (!empty($insuredCases)) {
                    $cases = array_merge($cases, $insuredCases);
                }
            }
        }


        return response()->json($cases);
    }

    /**
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ClientExceptionInterface
     */
    public function getDetailsOfCase(Request $request)
    {
        $state = $request->state;
        $case_id = $request->case_id;

        $detailCase = CasesModel::GetDataDetailsbyCaseId($case_id);

        if (!$detailCase) {
            return response()->json(['error' => 'Case not found'], 404);
        }

        // Process the first item in the array
        $processedStage = StageHelper::processStage($detailCase[0]['stage']);
        $detailCase[0]['step'] = $processedStage;

        if ($detailCase[0]['stage'] == 'PFS CRN 57.105') {
            $detailCase[0]['stage'] = 'Appeal';
        } elseif ($detailCase[0]['stage'] == 'Witnesses') {
            $detailCase[0]['stage'] = 'Trial';
        } elseif ($detailCase[0]['stage'] == 'Settlement Negotiations') {
            $detailCase[0]['stage'] = 'Settlement';
        }

        return response()->json($detailCase);
    }


    public function getFilesbyCaseId(Request $request)
    {
        /**this has to get case_id to get files by the API**/
        $caseId = $request->get('case_id');


        $documentTypeIds = [$this->folderType, $this->document_type,'152395','430274','25669'];

        $client = HttpClient::create(['verify_peer' => false, 'verify_host' => false]);

        $response = $client->request('POST', $this->baseUrl."/gettoken", [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode([]),
        ]);



        if ($response->getStatusCode() !== 200) {
            return response()->json(['error' => 'Failed to get token'], 404);
        }

        $content = $response->getContent();
        $res = json_decode($content, true);
        $token = $res['data'];

        //Get if it's CA cases
        $cod = substr(trim($caseId),0,2);

        if ($cod=='CA'){
            //California Docs API
            $response = $client->request('GET', $this->docsUrl."/api/documents/docscaliforniabycaseid?case_id=".$caseId, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'x-api-key' => $this->apiKeyDocs,
                ],
            ]);

        }else{
            //Florida Docs API
            $response = $client->request('GET', $this->docsUrl."/api/documents/documentsbycaseid?case_id=".$caseId, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'x-api-key' => $this->apiKeyDocs,
                ],
            ]);
        }


        if ($response->getStatusCode() !== 200) {
            return response()->json(['error' => 'Error fetching documents'], 404);
        }

        $documents = json_decode($response->getContent(), true);


        if (!empty($documentTypeIds)) {
            $documents = array_filter($documents, function ($item) use ($documentTypeIds) {
                return in_array($item['documenttypesid'], $documentTypeIds);
            });
        }

        // Function to build a tree structure
        $buildTree = function ($items, $pathKey) {
            $tree = [];
            foreach ($items as $item) {
                $parts = explode(' / ', $item[$pathKey]);
                $current = &$tree;
                foreach ($parts as $part) {
                    if (!isset($current[$part])) {
                        $current[$part] = [];
                    }
                    $current = &$current[$part];
                }
                $current[] = [
                    'filename' => $item['filename'],
                    'filetype' => $item['filetype'],
                    'documenttypeid' => $item['documenttypesid'],
                    'document_type_path' => $item['document_type_path'],
                    'attachmentsid' => $item['attachmentsid'],
                ];
            }
            return $tree;
        };

        $groupedDocuments = $buildTree($documents, 'document_type_path');

        $excludedFolders = ['Litigation'];
        foreach ($excludedFolders as $folder) {
            if (isset($groupedDocuments[$folder])) {
                // Check if the folder has children that are in $documentTypeIds
                $children = $groupedDocuments[$folder];
                foreach ($children as $childKey => $child) {
                    if (is_array($child) && !empty($child)) {
                        // If the child is a folder, keep it if it has documents
                        $groupedDocuments[$childKey] = $child;
                    }
                }
                unset($groupedDocuments[$folder]);
            }
        }

        if (isset($groupedDocuments['Client Documents'])) {
            $clientDocuments = $groupedDocuments['Client Documents'];
            unset($groupedDocuments['Client Documents']);
            $groupedDocuments = array_merge(['Client Documents' => $clientDocuments], $groupedDocuments);
        } elseif (isset($groupedDocuments['Upload HO Portal'])) {
            $clientDocuments = $groupedDocuments['Upload HO Portal'];
            unset($groupedDocuments['Upload HO Portal']);
            $groupedDocuments = array_merge(['Upload HO Portal' => $clientDocuments], $groupedDocuments);
        }elseif (isset($groupedDocuments['Claims Management / Final Invoice - Provider'])) {
            $clientDocuments = $groupedDocuments['Claims Management / Final Invoice - Provider'];
            unset($groupedDocuments['Claims Management / Final Invoice - Provider']);
            $groupedDocuments = array_merge(['Final Invoice - Provider' => $clientDocuments], $groupedDocuments);
        }elseif (isset($groupedDocuments['Claims Management / LOP'])) {
            $clientDocuments = $groupedDocuments['Claims Management / LOP'];
            unset($groupedDocuments['Claims Management / LOP']);
            $groupedDocuments = array_merge(['LOP' => $clientDocuments], $groupedDocuments);
        }elseif (isset($groupedDocuments['Correspondence'])) {
            $clientDocuments = $groupedDocuments['Correspondence'];
            unset($groupedDocuments['Correspondence']);
            $groupedDocuments = array_merge(['Correspondence' => $clientDocuments], $groupedDocuments);
        }

        return response()->json($groupedDocuments);
    }


    public function  downloadFileClient(Request $request){

        // Ensure the downloads directory exists
        $downloadsDirectory = storage_path('app/downloads');
        if (!file_exists($downloadsDirectory)) {
            mkdir($downloadsDirectory, 0777, true);
        }

        $client = HttpClient::create(['verify_peer' => false, 'verify_host' => false]);

        $response = $client->request('POST', $this->baseUrl."/gettoken", [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode([]),
        ]);

        if ($response->getStatusCode() !== 200) {
            return response()->json(['error' => 'Failed to get token'], 404);
        }

        $content = $response->getContent();
        $res = json_decode($content, true);
        $token = $res['data'];

        $files = $request->input('files'); // Array of files with metadata

        if (empty($files)) {
            return response()->json(['message' => 'No files provided'], 400);
        }

        if (count($files) === 1) {
            // If only one file is selected, return the file directly
            $file = $files[0];
            $attachmentId = $file['fileId'];
            $filename = $file['filename'];
            $filetype = $file['filetype'];

            // Log the filename and filetype for debugging
            Log::info("Downloading file: {$filename}, type: {$filetype}");


            try {
                $response = $client->request('GET', $this->docsUrl . "/api/documents/download?attachmentsid={$attachmentId}", [
                    'headers' => [
                        'x-api-key' => $this->apiKeyDocs,
                        'x-token' => $token,
                    ],
                ]);

                $tempFilePath = storage_path("app/downloads/{$filename}");
                file_put_contents($tempFilePath, $response->getContent());

                // Check if the file was saved successfully
                if (!file_exists($tempFilePath)) {
                    Log::error("Failed to save file: {$tempFilePath}");
                    return response()->json(['error' => 'Failed to save file'], 500);
                }

                // Return the file with the correct MIME type
                return response()->download($tempFilePath, $filename, [
                    'Content-Type' => $filetype,
                ])->deleteFileAfterSend(true);
            } catch (\Exception $e) {
                Log::error("File download failed: " . $e->getMessage());
                return response()->json(['error' => 'File download failed'], 500);
            }
        } else {
            // If multiple files are selected, create a ZIP file
            $zip = new \ZipArchive();
            $zipFileName = storage_path('app/downloads/files.zip');

            if ($zip->open($zipFileName, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                Log::error("Failed to create ZIP file: {$zipFileName}");
                return response()->json(['error' => 'Failed to create ZIP file'], 500);
            }

            foreach ($files as $file) {
                $attachmentId = $file['fileId'];
                $filename = $file['filename'];
                $filetype = $file['filetype'];

                try {
                    $response = $client->request('GET', $this->docsUrl . "/api/documents/download?attachmentsid={$attachmentId}", [
                        'headers' => [
                            'x-api-key' => $this->apiKeyDocs,
                            'x-token' => $token,
                        ],
                    ]);

                    // Save the file with the correct filename and extension
                    $tempFilePath = storage_path("app/downloads/{$filename}");
                    file_put_contents($tempFilePath, $response->getContent());

                    // Add the file to the ZIP archive with the correct filename
                    $zip->addFile($tempFilePath, $filename);
                } catch (\Exception $e) {
                    Log::error("File download failed for attachment ID {$attachmentId}: " . $e->getMessage());
                    continue;
                }
            }

            $zip->close();

            // Check if the ZIP file was created successfully
            if (!file_exists($zipFileName)) {
                Log::error("Failed to create ZIP file: {$zipFileName}");
                return response()->json(['error' => 'Failed to create ZIP file'], 500);
            }

            return response()->download($zipFileName, "files.zip", [
                'Content-Type' => 'application/zip',
            ])->deleteFileAfterSend(true);
        }
    }


    public function downloadFileStage(Request $request){

        $attachmentId = $request->input('attachmentId');

        // Validate the attachment ID
        if (empty($attachmentId)) {
            return response()->json(['error' => 'Attachment ID is required'], 400);
        }

        $client = HttpClient::create(['verify_peer' => false, 'verify_host' => false]);

        try {
            $response = $client->request('GET', $this->docsUrl . "/api/documents/download?attachmentsid={$attachmentId}", [
                'headers' => [
                    'x-api-key' => $this->apiKeyDocs
                ],
            ]);

            $data = $response->getHeaders();
            $contentType = $data["content-type"][0];
            $info = $data["content-disposition"][0];
            $arr_info = explode(";", $info);
            $raw_filename = trim($arr_info[1]);

            $clean_info = explode('=', $raw_filename);
            $filename = $clean_info[1];

            // Store the file in the public directory
            $tempFilePath = "public/downloads/{$filename}";
            Storage::put($tempFilePath, $response->getContent());

            // Generate a public URL for the file
            $publicUrl = Storage::url($tempFilePath);

            // Return the public URL in the response
            return response()->json(['url' => $publicUrl]);

        } catch (\Exception $e) {
            Log::error("File download failed: " . $e->getMessage());
            return response()->json(['error' => 'File download failed'], 500);
        }

    }

    public function getMessages(Request $request){
        $caseId = $request->get('case_id');

        $messages = CasesModel::GetCaseMessagesbyCaseId($caseId);

        if (!$messages) {
            return response()->json(['error' => 'Messages not found'], 404);
        }

        return response()->json($messages);
    }
    public function saveMessages(Request $request)
    {
        $validated = $request->validate([
            'case_id' => 'required|string',
            'message' => 'required|string|max:5000',
        ]);

        try {
            CasesModel::saveMessagesByCaseId(
                $validated['case_id'],
                $validated['message']
            );

            return response()->json([
                'success' => true,
                'message' => 'Message saved successfully.',
            ], 201);

        } catch (\Exception $e) {
            \Log::error('saveMessages error: ' . $e->getMessage(), [
                'case_id' => $validated['case_id'] ?? null,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to save message.',
            ], 500);
        }
    }



    public function getFilesSummitedDocs(Request $request)
    {
        $caseId = $request->get('case_id');

        $client = HttpClient::create(['verify_peer' => false, 'verify_host' => false]);

        $response = $client->request('POST', $this->baseUrl . "/gettoken", [
            'headers' => ['Content-Type' => 'application/json'],
            'body'    => json_encode([]),
        ]);

        if ($response->getStatusCode() !== 200) {
            return response()->json(['error' => 'Failed to get token'], 404);
        }

        $token = json_decode($response->getContent(), true)['data'];

        $cod = substr(trim($caseId), 0, 2);

        if ($cod === 'CA') {
            $response = $client->request('GET', $this->docsUrl . "/api/documents/docscaliforniabycaseid?case_id=" . $caseId, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'x-api-key'     => $this->apiKeyDocs,
                ],
            ]);
        } else {
            $response = $client->request('GET', $this->docsUrl . "/api/documents/documentsbycaseid?case_id=" . $caseId, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'x-api-key'     => $this->apiKeyDocs,
                ],
            ]);
        }

        if ($response->getStatusCode() !== 200) {
            return response()->json(['error' => 'Error fetching documents'], 404);
        }

        $documents = json_decode($response->getContent(), true);

        $allowedFolders = [
            'LOP',
            'Attorney Retainer',
            'Final Invoice - Provider',
            'Affidavit of Loss',
            'REPORTS',
        ];


        $documents = array_values(array_filter($documents, function ($item) use ($allowedFolders) {
            $path = $item['document_type_path'] ?? '';
            foreach ($allowedFolders as $folder) {
                if (str_contains($path, $folder)) {
                    return true;
                }
            }
            return false;
        }));

        if (empty($documents)) {
            return response()->json([]);
        }

        // Build tree grouped by document_type_path
        $buildTree = function ($items, $pathKey) {
            $tree = [];
            foreach ($items as $item) {
                $parts   = explode(' / ', $item[$pathKey]);
                $current = &$tree;
                foreach ($parts as $part) {
                    if (!isset($current[$part])) {
                        $current[$part] = [];
                    }
                    $current = &$current[$part];
                }
                $current[] = [
                    'filename'           => $item['filename'],
                    'filetype'           => $item['filetype'],
                    'documenttypeid'     => $item['documenttypesid'],
                    'document_type_path' => $item['document_type_path'],
                    'attachmentsid'      => $item['attachmentsid'],
                ];
            }
            return $tree;
        };

        $groupedDocuments = $buildTree($documents, 'document_type_path');

        $priorityFolders = [
            'Attorney Retainer',
            'LOP',
            'Final Invoice - Provider',
            'Affidavit of Loss',
            'REPORTS',
        ];

        foreach ($priorityFolders as $folder) {
            if (isset($groupedDocuments[$folder])) {
                $pinned = $groupedDocuments[$folder];
                unset($groupedDocuments[$folder]);
                $groupedDocuments = array_merge([$folder => $pinned], $groupedDocuments);
                break; // Only pin the first match
            }
        }

        return response()->json($groupedDocuments);
    }


    /**
     * Search and retrieve files matching specific document type keywords.
     *
     * @param array $response  - The HTTP response containing the documents JSON
     * @param array $keywords  - Keywords to search for (e.g. ['Retainer Agreement', 'LOP'])
     * @return array
     */
    public function findDocumentsByKeywords($response, array $keywords = []): array
    {
        $documents = json_decode($response->getContent(), true);

        if (empty($documents) || empty($keywords)) {
            return [];
        }

        // Normalize keywords to lowercase for case-insensitive matching
        $normalizedKeywords = array_map('strtolower', $keywords);

        $found = [];

        foreach ($documents as $item) {
            // Fields to search within
            $searchableText = strtolower(implode(' ', array_filter([
                $item['filename']           ?? '',
                $item['document_type_path'] ?? '',
            ])));

            foreach ($normalizedKeywords as $keyword) {
                if (str_contains($searchableText, $keyword)) {
                    $found[$keyword][] = [
                        'filename'           => $item['filename']           ?? null,
                        'filetype'           => $item['filetype']           ?? null,
                        'documenttypeid'     => $item['documenttypesid']    ?? null,
                        'document_type_path' => $item['document_type_path'] ?? null,
                        'attachmentsid'      => $item['attachmentsid']      ?? null,
                    ];
                    break; // Avoid duplicate entries if multiple keywords match the same file
                }
            }
        }

        return $found;
    }


    public function changeStatusSubmmitedDocs(Request $request)
    {
        $record_id = $request->input('record_id');



        // Get token
        $tokenResponse = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post($this->baseUrl . '/gettoken', []);

        if ($tokenResponse->failed()) {
            return response()->json(['error' => 'Failed to get token'], 404);
        }

        $token = $tokenResponse->json('data');



        // PUT request to change status
        $response = Http::withHeaders([
            'x-api-key'     => $this->apiKeyDocs,
            'Content-Type'  => 'application/json',
            'x-token'       => $token,
            'Authorization' => 'Basic U2FuZGJveDpGaldKTnhuOFRiS3oyTXo0YVJGUXZuZjhBcFBMdWc3Mg==',
        ])->put('https://pmcdev.claimpay.net' . '/webservice/Cases/Record/' . $record_id, [
            'pre_litigation_status' => 'Inspection Pending',
        ]);


        if ($response->failed()) {
            return response()->json(['error' => 'Failed to update status'], 500);
        }

        return response()->json([
            'success' => true,
            'data'    => $response->json(),
        ]);
    }

}
