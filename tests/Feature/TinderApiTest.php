<?php

namespace Tests\Feature;

use App\Models\Likes;
use App\Models\mating;
use App\Models\Pets;
use App\Models\User;
use App\Notifications\MatchNotification;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\Passport;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TinderApiTest extends ApiTestCase
{
    public function test_tinder_like_creates_match_notifications(): void
    {
        Notification::fake();

        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $petA = new Pets();
        $petA->name = 'A-Pet';
        $petA->ownerID = $userA->id;
        $petA->type = 'Dog';
        $petA->breed = 'Labrador';
        $petA->gender = 'Male';
        $petA->birth_date = '2020-01-01';
        $petA->file_path = 'pdfs/a.pdf';
        $petA->image_path = 'images/a.jpg';
        $petA->save();

        $petB = new Pets();
        $petB->name = 'B-Pet';
        $petB->ownerID = $userB->id;
        $petB->type = 'Dog';
        $petB->breed = 'Beagle';
        $petB->gender = 'Female';
        $petB->birth_date = '2020-02-01';
        $petB->file_path = 'pdfs/b.pdf';
        $petB->image_path = 'images/b.jpg';
        $petB->save();

        Passport::actingAs($userA);
        // Ownership check: userA cannot open mating for userB's pet.
        $response = $this->post('/api/OpenToMate', ['id' => $petB->id]);
        $response->assertStatus(403);

        // userA can open mating for their own pet.
        $response = $this->post('/api/OpenToMate', ['id' => $petA->id]);
        $response->assertOk();

        // Step 1: A likes B (no reciprocal match yet).
        $response = $this->post('/api/Like', [
            'liker_id' => $petA->id,
            'liked_id' => $petB->id,
        ]);
        $response->assertOk();

        // Step 2: B likes A (reciprocal match triggers notifications to both).
        Passport::actingAs($userB);
        $response = $this->post('/api/Like', [
            'liker_id' => $petB->id,
            'liked_id' => $petA->id,
        ]);
        $response->assertOk();

        Notification::assertSentTo([$userA, $userB], MatchNotification::class);
    }
}

