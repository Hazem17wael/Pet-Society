<?php

namespace Tests\Feature;

use App\Models\Pets;
use App\Models\User;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use Tests\TestCase;

class PetApiTest extends ApiTestCase
{
    public function test_pet_flow_add_update_and_delete(): void
    {
        Storage::fake();

        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Passport::actingAs($userA);

        $pdf = UploadedFile::fake()->create('pet.pdf', 100, 'application/pdf');
        $image = UploadedFile::fake()->create('pet.jpg', 100, 'image/jpeg');

        $response = $this->post('/api/addPet', [
            'name' => 'Buddy',
            'breed' => 'Labrador',
            'gender' => 'Male',
            'birth_date' => '2020-01-01',
            'file' => $pdf,
            'image' => $image,
        ]);

        $response->assertOk();

        $pet = Pets::first();
        $this->assertNotNull($pet);

        $response = $this->putJson('/api/updateName', [
            'petID' => $pet->id,
            'name' => 'NewBuddy',
        ]);
        $response->assertOk();
        $response->assertSeeText('Name Updated');

        $pdf2 = UploadedFile::fake()->create('pet2.pdf', 100, 'application/pdf');
        $response = $this->put('/api/updatePdf', [
            'petID' => $pet->id,
            'file' => $pdf2,
        ]);
        $response->assertOk();
        $response->assertSeeText('Updated');

        $image2 = UploadedFile::fake()->create('pet2.jpg', 100, 'image/jpeg');
        $response = $this->put('/api/updateImage', [
            'petID' => $pet->id,
            'image' => $image2,
        ]);
        $response->assertOk();
        $response->assertSeeText('Updated');

        $response = $this->post('/api/removePet/' . $pet->id);
        $response->assertOk();
        $response->assertJson(['result' => 'Done']);

        // Pet belongs to userA; userB should not be able to delete it after we deleted it.
        // Re-create for a negative authorization check.
        Passport::actingAs($userA);
        $pet = Pets::create([
            'name' => 'Buddy2',
            'ownerID' => $userA->id,
            'type' => 'Dog',
            'breed' => 'Labrador',
            'gender' => 'Male',
            'birth_date' => '2020-01-02',
            'file_path' => 'pdfs/pet.pdf',
            'image_path' => 'images/pet.jpg',
        ]);

        Passport::actingAs($userB);
        $response = $this->post('/api/removePet/' . $pet->id);
        $response->assertOk();
        $response->assertJson(['result' => 'Pet not found']);
    }
}

