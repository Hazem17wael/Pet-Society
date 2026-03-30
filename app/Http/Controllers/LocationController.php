<?php

namespace App\Http\Controllers;

use App\Models\location;
use App\Models\locationComment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;



class LocationController extends Controller
{
    public function addLocation(Request $request)
    {
        // Validate the request data
        $validatedData = $request->validate([
            'name' => 'required|string',
            'phone' => 'required|string',
            'address' => 'required|string',
            'type' => 'required|in:hospital,clinic,park,hotel,shelter,cafe',
            'description' => 'nullable|string',
            'time' => 'required|string',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048', // Adjust max file size and allowed image types as needed
        ]);

        $imagePath = $request->file('image')->store('public/location');

        $imageUrl = Storage::url($imagePath);

        $location = Location::create([
            'name' => $validatedData['name'],
            'phone' => $validatedData['phone'],
            'address' => $validatedData['address'],
            'type' => $validatedData['type'],
            'description' => $validatedData['description'],
            'time' => $validatedData['time'],
            'image' => $imageUrl,
        ]);

        return response()->json(['message' => 'Location added successfully']);
    }


    public function getLocation($type)
    {
        $locations = Location::where('type', $type)->get();

        $formattedLocations = $locations->map(function ($location) {
            return [
                'id' => $location->id,
                'name' => $location->name,
                'phone' => $location->phone,
                'address' => $location->address,
                'type' => $location->type,
                'description' => $location->description,
                'time' => $location->time,
                'image' => asset($location->image),
                'created_at' => $location->created_at,
                'updated_at' => $location->updated_at,
            ];
        });

        return response()->json(['location' => $formattedLocations]);
    }

        public function getComment($id)
    {
        $comments = DB::table('location_comments')
            ->join('users', 'location_comments.user_id', '=', 'users.id')
            ->join('locations', 'location_comments.location_id', '=', 'locations.id')
            ->select('location_comments.*', 'users.name as user_name', 'locations.name as location_name')
            ->where('location_comments.location_id', $id)
            ->get();

        return response()->json(['comment' => $comments]);
    }


    public function postComment(Request $request)
    {
        try {
            // Validate the request data
            $validatedData = $request->validate([
                'location_id' => 'required|integer',
                'comment' => 'required|string',
            ]);

            // Create the location comment
            $locationComment = LocationComment::create([
                'user_id' => Auth::id(),
                'location_id' => $validatedData['location_id'],
                'comment' => $validatedData['comment']
            ]);

            if ($locationComment) {
                return response()->json([
                    'message' => 'Your comment created successfully',
                ]);
            } else {
                return response()->json(['message' => 'Location comment not created successfully'], 404);
            }
        } catch (\Exception $e) {
            // Log the exception details
            \Log::error('Error creating location comment: ' . $e->getMessage());
            // Return a generic error message
            return response()->json(['message' => 'Internal server error'], 500);
        }
    }




}
