<?php

namespace App\Http\Controllers;

use App\Models\Likes;
use App\Models\mating as Mating;
use App\Models\Pets;
use App\Models\User;
use App\Notifications\MatchNotification;
use App\Http\Requests\TinderLikeRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;


class Tinder extends Controller
{
    public function index($id = null)
    {
        try {

            $pet=Pets::find($id);
            if (!$pet) {
                return response()->json(['error' => 'Pet not found'], 404);
            }
            $data = DB::table('matings')
                ->join('pets', 'matings.pet_id', '=', 'pets.id')
                ->leftJoin('likes', function($join) use ($id) {
                    $join->on('pets.id', '=', 'likes.liked_id')
                        ->where('likes.liker_id', '=', $id);
                })
                ->where('matings.pet_id', '!=', $id)
                ->whereNull('likes.liked_id')
                ->where('pets.gender', '!=',$pet->gender)
                ->where('pets.owner_id', '!=',$pet->owner_id)// Add this condition
                ->select('pets.*')
                ->get();


            $pets = $data->map(function ($adoption) {
                return [
                    'id' => $adoption->id,
                    'name' => $adoption->name,
                    'breed' => $adoption->breed,
                    'type' => $adoption->type,
                    'gender' => $adoption->gender,
                    'birth_date' => $adoption->birth_date,
                    'file_path' => asset($adoption->file_path),
                    'image_path' => asset($adoption->image_path),
                ];
            });

            return response()->json($pets);
        } catch (\Exception $e) {
            // Log the exception
            logger('Error fetching data: ' . $e->getMessage());

            return response()->json(['error' => 'Failed to fetch data'], 500);
        }
    }



    public function OpenToMate(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|integer|exists:pets,id',
            ]);

            // Find the pet by ID
            $pet = Pets::findOrFail($request->id);

            // Only allow the owner to open mating for their own pet.
            if ((int) $pet->owner_id !== (int) Auth::id()) {
                return response()->json(['error' => 'Forbidden'], 403);
            }

            // Check if a mating entry already exists for this pet
            $existingMating = Mating::where('pet_id', $pet->id)->first();

            if ($existingMating) {
                return response()->json(['error' => 'Mating entry already exists for this pet'], 409);
            }

            // Create a new mating entry
            Mating::create([
                'pet_id' => $pet->id
            ]);

            return response()->json(['message' => 'Mate created successfully']);
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Pet not found'], 404);
        }
    }

    public function like(TinderLikeRequest $request)
    {
        $existingLike = Likes::where('liker_id', $request->liker_id)
            ->where('liked_id', $request->liked_id)
            ->first();

        if ($existingLike) {
            return response()->json(['message' => 'Like already exists.'], 409);
        }

        $like = Likes::create([
            'liker_id' => $request->liker_id,
            'liked_id' => $request->liked_id,
        ]);


        $reciprocalLike = Likes::where('liker_id', $request->liked_id)
            ->where('liked_id', $request->liker_id)
            ->first();

        if ($reciprocalLike) {
            $likedPet = Pets::findOrFail($request->liked_id);
            $likedOwner = User::findOrFail($likedPet->owner_id);
            /** @var \App\Models\User $authUser */
            $authUser = Auth::user();

            // Notify both owners with proper `User` instances.
            $likedOwner->notify(new MatchNotification($authUser));
            $authUser->notify(new MatchNotification($likedOwner));
        }

        return response()->json(['success' => true]);
    }


    public function getMatchesWithOwnerInfo($id)
    {
        $pet = Pets::find($id);

        if (!$pet) {
            return response()->json(['error' => 'Pet not found'], 404);
        }

        $petData = [
            'id' => $pet->id,
            'name' => $pet->name,
           // 'breed' => $pet->breed,
            'type' => $pet->type,
            'gender' => $pet->gender,
            'birth_date' => $pet->birth_date,
            'file_path' => asset($pet->file_path),
            'image_path' => asset($pet->image_path),
        ];

        // Retrieve all matches where $id is either liker_id or liked_id
        // Retrieve all matches where $id is either liker_id or liked_id
        $matches = Likes::select('pets.*', 'users.id as owner_id','users.name as owner_name', 'users.email as owner_email', 'users.phone as owner_phone')
            ->join('pets', function ($join) use ($id) {
                $join->on('likes.liker_id', '=', 'pets.id')
                    ->where('likes.liked_id', '=', $id); // Case where $id is liked_id and liker_id is pet.id
            })
            ->orWhere(function ($query) use ($id) {
                $query->join('pets', function ($join) use ($id) {
                    $join->on('likes.liked_id', '=', 'pets.id')
                        ->where('likes.liker_id', '=', $id); // Case where $id is liker_id and liked_id is pet.id
                });
            })
            ->orWhere(function ($query) use ($id) {
                // Add an additional OR clause to handle reciprocal matches
                $query->join('likes as l2', function ($join) use ($id) {
                    $join->on('likes.liker_id', '=', 'l2.liked_id')
                        ->where('likes.liked_id', '=', $id)
                        ->where('l2.liker_id', '=', 'likes.liker_id'); // Ensure reciprocal relationship
                });
            })
            ->join('users', 'pets.owner_id', '=', 'users.id')
            ->get()
            ->map(function ($match) {
                return [
                    'id' => $match->id,
                    'name' => $match->name,
                   // 'breed' => $match->breed,
                    'type' => $match->type,
                    'gender' => $match->gender,
                    'birth_date' => $match->birth_date,
                    'file_path' => asset($match->file_path),
                    'image_path' => asset($match->image_path),
                    'owner_id' => $match->owner_id,
                    'owner_name' => $match->owner_name,
                    'owner_email' => $match->owner_email,
                    'owner_phone' => $match->owner_phone,
                ];
            });

        return response()->json(['matches' => $matches, 'pet' => $petData]);
    }



}
