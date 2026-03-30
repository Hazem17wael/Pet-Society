<?php

namespace App\Http\Controllers;

use App\Models\adoption;
use App\Models\interestedAdoption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AdoptionController extends Controller
{
    public function addAdoption(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'name' => 'required|string',
                'breed' => 'required|string',
                'gender' => 'required|string',
                'birth_date' => 'required|date',
                // `file` is stored in `file_path` (PDF), while `image` is stored in `image_path`.
                'file' => 'required|file|mimes:pdf',
                'image' => 'required|image|max:2048',
            ]);

            $pdfPath = $request->file('file')->store('public/pdfs');
            $imagePath = $request->file('image')->store('public/pets');

            $adoption = new Adoption();
            $adoption->name = $validatedData['name'];
            $adoption->ownerID = Auth::id();
            // On sqlite, `ownerID` and `owner_id` collide (case-insensitive identifiers),
            // so only set the legacy column.
            if (DB::getDriverName() !== 'sqlite') {
                $adoption->owner_id = Auth::id();
            }
            $adoption->breed = $validatedData['breed'];
            $adoption->type = 'Dog';
            $adoption->gender = $validatedData['gender'];
            $adoption->birth_date = $validatedData['birth_date'];
            $adoption->file_path = $pdfPath;
            $adoption->image_path = $imagePath;

            $adoption->save();

            Log::info('Adoption added successfully', ['adoption_id' => $adoption->id]);
            return response()->json(['message'=>'Adoption added successfully']);
        } catch (\Exception $e) {
            Log::error('Error adding adoption: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to add adoption'], 500);
        }
    }


    public function ShowAdoption()
    {
        $authId = Auth::id();
        $adoptions = Adoption::whereNotIn('id', function ($query) use ($authId) {
            $query->select('adoption_id')
                ->from('interested_adoptions')
                ->where('user_id', $authId);
        })->get();

        $formattedAdoptions = $adoptions->map(function ($adoption) {
            return [
                'id' => $adoption->id,
                'name' => $adoption->name,
                'breed' => $adoption->breed,
                'type' => $adoption->type,
                    'gender' => $adoption->gender,
                'birth_date' => date('d-m-Y', strtotime($adoption->birth_date)),
                'file_path' => asset($adoption->file_path),
                'image_path' => asset($adoption->image_path),
            ];
        });

        return response()->json(['adaption' => $formattedAdoptions]);
    }

    public function interested(Request $request)
    {
        try {
            $validatedData = $request->validate(['id'=> ['required', 'integer', Rule::exists('adoptions', 'id')],]);

            $like= new interestedAdoption();
            $like->adoption_id=$validatedData['id'];
            $like->user_id=Auth::id();
            $like->save();

            return response()->json(['message'=>"Done"]);

        }catch (\Exception $e) {
            Log::error('Error in interested: ' . $e->getMessage());
            return response()->json(['error' => 'ERROR'], 500);
        }
    }

    public function fetchAdoptionSummary()
    {
        $userId = Auth::id();


        $myAdoptionDogs = DB::table('adoptions')
            ->select('adoptions.*')
            ->where('adoptions.owner_id', $userId)
            ->get();


        return response()->json($myAdoptionDogs->map(function ($adoption) {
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
        }), 200);
    }


    public function userData()
    {
        $userId = Auth::id();

        return response()->json($interestedUsers = DB::table('interested_adoptions')
            ->select('users.*')
            ->join('users', 'interested_adoptions.user_id', '=', 'users.id')
            ->join('adoptions', 'interested_adoptions.adoption_id', '=', 'adoptions.id')
            ->where('adoptions.owner_id', $userId)
            ->get());
    }


    public function dog()
    {
        $userId = Auth::id();

        $dogsImInterestedIn = DB::table('interested_adoptions')
            ->select('adoptions.*')
            ->join('adoptions', 'interested_adoptions.adoption_id', '=', 'adoptions.id')
            ->where('interested_adoptions.user_id', $userId)
            ->get();

        return response()->json($dogsImInterestedIn->map(function ($adoption) {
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
        }));
    }

    public function deleteAdoption($id)
    {
        try {
            $adoption = Adoption::find($id);

            if (!$adoption) {
                return response()->json(['error' => 'Adoption not found'], 404);
            }

            // Check if the authenticated user is the owner of the adoption
            if ($adoption->owner_id != Auth::id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $adoption->delete();

            return response()->json(['message' => 'Adoption deleted successfully'], 200);
        } catch (\Exception $e) {
            Log::error('Error deleting adoption: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to delete adoption'], 500);
        }
    }

    public function deleteInterestedAdoption($id)
    {
        try {
            // Ensure the user is authenticated
            $userId = Auth::id();
            if (!$userId) {
                return response()->json(['error' => 'Unauthenticated.'], 401);
            }

            // Find the interested adoption record
            $interestedAdoption = InterestedAdoption::where('id', $id)
                ->where('user_id', $userId)
                ->first();

            if (!$interestedAdoption) {
                return response()->json(['error' => 'Interested adoption not found.'], 404);
            }

            // Delete the interested adoption record
            $interestedAdoption->delete();

            return response()->json(['message' => 'Interested adoption deleted successfully.'], 200);
        } catch (\Exception $e) {
            // Handle exceptions
            return response()->json(['error' => 'Failed to delete interested adoption.'], 500);
        }
    }

}
