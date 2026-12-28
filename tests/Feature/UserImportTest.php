<?php

namespace Tests\Feature;

use App\Services\FolioService;
use Illuminate\Http\UploadedFile;
use Mockery\MockInterface;
use Tests\TestCase;

class UserImportTest extends TestCase
{
    public function test_the_downloaded_template_can_be_imported(): void
    {
        $this->mock(FolioService::class, function (MockInterface $mock) {
            $mock->shouldReceive('getServicePoints')->once()->andReturn([
                'servicepoints' => [['id' => 'desk-1', 'pickupLocation' => true]],
            ]);
            $mock->shouldReceive('importUsers')->once()
                ->withArgs(fn ($token, $tenant, $payload) => $payload['totalRecords'] === 1
                    && $payload['users'][0]['username'] === 'jhandey'
                    && $payload['users'][0]['personal']['dateOfBirth'] === '1995-10-10')
                ->andReturn(['createdRecords' => 1, 'failedRecords' => 0]);
        });

        $this->withSession(['folio_token' => 'token', 'folio_tenant' => 'tenant']);

        $template = $this->get(route('template.download'))->assertOk()->baseResponse->getFile();

        $this->post(route('import.process'), [
            'file' => new UploadedFile($template->getPathname(), 'users.xlsx', null, null, true),
        ])->assertSessionMissing('error')->assertSessionHas('success');
    }
}
