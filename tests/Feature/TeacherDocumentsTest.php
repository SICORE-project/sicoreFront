<?php

namespace Tests\Feature;

use App\Services\Parametrage\TeacherDocumentService;
use App\Support\TeacherDocuments;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TeacherDocumentsTest extends TestCase
{
    private function request(array $types, array $files): Request
    {
        return Request::create('/x', 'POST', ['documents' => $types], [], ['documents' => $files]);
    }

    private function pdf(string $name = 'cni.pdf', int $ko = 50): UploadedFile
    {
        return UploadedFile::fake()->create($name, $ko, 'application/pdf');
    }

    public function test_empty_rows_are_ignored_and_filled_rows_are_kept(): void
    {
        $request = $this->request(
            [['type' => 'cni'], ['type' => ''], ['type' => 'diplome']],
            [0 => ['fichier' => $this->pdf()], 2 => ['fichier' => $this->pdf('diplome.pdf')]],
        );

        $rows = TeacherDocuments::validate($request);

        $this->assertSame(['cni', 'diplome'], array_column($rows, 'type'));
        $this->assertSame('diplome.pdf', $rows[1]['fichier']->getClientOriginalName());
        $this->assertSame([], TeacherDocuments::validate($this->request([], [])));
    }

    public function test_invalid_rows_are_refused_before_any_api_call(): void
    {
        foreach ([
            'type sans fichier' => $this->request([['type' => 'cni']], []),
            'fichier sans type' => $this->request([['type' => '']], [['fichier' => $this->pdf()]]),
            'format refusé' => $this->request([['type' => 'cni']], [['fichier' => UploadedFile::fake()->create('cni.docx', 10)]]),
            'plus de 5 Mo' => $this->request([['type' => 'cni']], [['fichier' => $this->pdf('lourd.pdf', 6000)]]),
            'type inconnu' => $this->request([['type' => 'passeport_x']], [['fichier' => $this->pdf()]]),
        ] as $case => $request) {
            try {
                TeacherDocuments::validate($request);
                $this->fail($case.' : la validation aurait dû échouer.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors(), $case);
            }
        }
    }

    public function test_upload_sends_a_multipart_request_to_the_documents_endpoint(): void
    {
        Http::fake(['*/admin/personnel/enseignants/12/documents' => Http::response(['message' => 'Pièce justificative enregistrée.'], 201)]);

        $result = app(TeacherDocumentService::class)->upload('admin/personnel/enseignants/12', [
            ['type' => 'cni', 'fichier' => $this->pdf()],
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame('Pièce justificative enregistrée.', $result['message']);
        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/admin/personnel/enseignants/12/documents')
            && $request->isMultipart()
            && collect($request->data())->contains(fn ($part) => $part['name'] === 'documents[0][type]' && $part['contents'] === 'cni')
            && collect($request->data())->contains(fn ($part) => $part['name'] === 'documents[0][fichier]' && ($part['filename'] ?? null) === 'cni.pdf'));
    }

    public function test_upload_failure_is_reported_with_the_api_errors(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Invalide', 'errors' => ['documents.0.fichier' => ['Chaque pièce doit peser 5 Mo au maximum.']]], 422)]);

        $result = app(TeacherDocumentService::class)->upload('ia/enseignants/3', [['type' => 'cni', 'fichier' => $this->pdf()]]);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('5 Mo au maximum', $result['message']);
    }

    public function test_no_document_means_no_api_call(): void
    {
        Http::fake();
        $this->assertTrue(app(TeacherDocumentService::class)->upload('ia/enseignants/3', [])['success']);
        Http::assertNothingSent();
    }
}
