<?php

namespace Tests\Feature;

use App\Models\adoption;
use App\Models\User;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;

class AdoptionApiTest extends ApiTestCase
{
    public function test_adoption_delete_enforces_ownership(): void
    {
        Storage::fake();

        $owner = User::factory()->create();
        $other = User::factory()->create();

        Passport::actingAs($owner);

        $pdf = UploadedFile::fake()->create('adoption.pdf', 100, 'application/pdf');
        $image = UploadedFile::fake()->create('adoption.jpg', 100, 'image/jpeg');

        $response = $this->post('/api/addAdoption', [
            'name' => 'Max',
            'breed' => 'Beagle',
            'gender' => 'Male',
            'birth_date' => '2020-02-01',
            'file' => $pdf,
            'image' => $image,
        ]);

        $response->assertOk();

        $adoption = adoption::firstOrFail();

        Passport::actingAs($other);
        $response = $this->delete('/api/adoptions/' . $adoption->id);
        $response->assertStatus(403);

        Passport::actingAs($owner);
        $response = $this->delete('/api/adoptions/' . $adoption->id);
        $response->assertOk();
        $response->assertJsonPath('message', 'Adoption deleted successfully');
    }
}

