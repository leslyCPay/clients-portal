<?php

namespace App\Http\Controllers\Api;

use App\Helpers\StageHelper;
use App\Http\Controllers\Controller;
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
    public function getInsuredData(Request $request){

        $client = HttpClient::create();

        $response = $client->request('GET', $this->baseUrl."/getnamebyemail?e_mail=".$request->email);

        if ($response->getStatusCode() === 404) {
            return new Response('Record does not exist', 404);
        }
        $content = $response->getContent();
        $res = json_decode($content, true);
        $names=[];
        foreach ($res['data'] as $value) {
            $names[] = $value['insured_name'];
        }
        return response()->json($names);
    }

    /**
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ClientExceptionInterface
     */
    public function getCases(Request $request)
    {

        $client = HttpClient::create();

        $response = $client->request('GET', $this->baseUrl."/getcasesbyinsuredsname?names=".$request->names);

        if ($response->getStatusCode() === 404) {
            return new Response('Record does not exist', 404);
        }
        $content = $response->getContent();

        $res = json_decode($content, true);

        $res = $res['data'];

        $mergedArray = [];


        foreach ($res as $subArray) {
            $data=[];
            // Add the key as 'recordid' to each subArray
            foreach ($subArray as $id =>$value) {
                $value['recordid']= $id;
                // Optionally, you can merge this into a new array
                $data[] = $value;

            }
            $mergedArray = array_merge($mergedArray, $data);
        }

        $includeFields = ['recordid','case_id', 'claim_number','status','state']; // Campos que SI queremos devolver

        $filteredData = array_map(function ($case) use ($includeFields) {
            return array_filter($case, function ($key) use ($includeFields) {
                return in_array($key, $includeFields);
            }, ARRAY_FILTER_USE_KEY);
        }, $mergedArray);

        return response()->json($filteredData);

    }

    /**
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ClientExceptionInterface
     */
    public function getDetailsOfCase(Request $request){

        $state= $request->state;

        $client = HttpClient::create();

        $response = $client->request('GET', $this->baseUrl."/getalldetails?case_id=".$request->case_id."&state=".$state);

        if ($response->getStatusCode() === 404) {
            return new Response('.Record does not exist', 404);
        }
        $content = $response->getContent();

        $res = json_decode($content, true);

        $processedStage = StageHelper::processStage($res['data']['stage']);
        $res['data']['step'] = $processedStage;

        if ($res['data']['stage']=='PFS CRN 57.105'){
            $res['data']['stage']='Appeal';
        }elseif($res['data']['stage']=='Witnesses'){
            $res['data']['stage']='Trial';
        }elseif ($res['data']['stage']=='Settlement Negotiations'){
            $res['data']['stage']='Settlement';
        }

        return response()->json($res['data']);
    }


    public function getFilesbyCaseId(Request $request)
    {
        /**this has to get case_id to get files by the API**/
        $caseId = $request->get('case_id');


        $documentTypeIds = [$this->folderType, $this->document_type];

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

        $excludedFolders = ['Litigation', 'Claims Management'];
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




}
