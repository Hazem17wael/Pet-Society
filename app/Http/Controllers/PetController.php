<?php

namespace App\Http\Controllers;

use App\Models\Pets;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\AddPetRequest;

class PetController extends Controller
{
    private function ownerColumn(): string
    {
        return DB::getDriverName() === 'sqlite' ? 'ownerID' : 'owner_id';
    }

    public function profile($id)
    {
        $pet = Pets::where($this->ownerColumn(), Auth::user()->id)->where('id', $id)->first();
        if (!$pet) {
            return response()->json(['error' => 'Pet not found'], 404);
        }

        return response($pet);
    }

    public function getPets()
    {
        $pets = Auth::user()->pets;

        $pets = $pets->map(function ($adoption) {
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

        return response()->json([
            'pet'=>$pets,
        ]);
    }

    public function AddPet(AddPetRequest $request)
    {
        $validated = $request->validated();

        $pdfFilePath = $request->file('file')->store('pdfs');
        $imageFilePath = $request->file('image')->store('images');

        $ownerId = Auth::user()->id;
        $isSqlite = DB::getDriverName() === 'sqlite';

        $petAttributes = [
            'name' => $validated['name'],
            // Write both columns to satisfy legacy NOT NULL constraints.
            'ownerID' => $ownerId,
            'type' => 'Dog',
            'breed' => $validated['breed'],
            'gender' => $validated['gender'],
            'birth_date' => $validated['birth_date'],
            'file_path' => $pdfFilePath,
            'image_path' => $imageFilePath,
        ];

        // On sqlite, `ownerID` and `owner_id` collide (case-insensitive identifiers),
        // so only write the legacy column.
        if (!$isSqlite) {
            $petAttributes['owner_id'] = $ownerId;
        }

        $pet = Pets::create($petAttributes);


        return response(['Your pet has been added successfully']);
    }

    public function updateOwner(Request $request)
    {
      $pet = Pets::where($this->ownerColumn(), Auth::user()->id)
          ->where('id', $request->input('petID'))
          ->first();
      if (!$pet) {
          return response()->json(['error' => 'Pet not found'], 404);
      }

      $newOwner = User::where('email', $request->input('email'))->first();

      if( $newOwner && Hash::check($request->input('password'),$newOwner->password))
      {
          $pet->ownerID=$newOwner->id;
          if (DB::getDriverName() !== 'sqlite') {
              $pet->owner_id=$newOwner->id;
          }
          $pet->save();
          return response("Updated");
      }
      else
      {
          return response('Email or Password incorrect');
      }

    }

    public function updateName(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'name' => 'required|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()]);
        }

        $pet = Pets::where($this->ownerColumn(), Auth::user()->id)
            ->where('id', $request->input('petID'))
            ->first();
        if (!$pet) {
            return response()->json(['error' => 'Pet not found'], 404);
        }
        $pet->name=$request->input('name');
        $pet->save();

        return response('Name Updated');
    }

    public function updatePdf(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'file' => 'required|mimes:pdf',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()]);
        }

        $pet = Pets::where($this->ownerColumn(), Auth::user()->id)
            ->where('id', $request->input('petID'))
            ->first();
        if (!$pet) {
            return response()->json(['error' => 'Pet not found'], 404);
        }

        $pet->file_path = $request->file('file')->store('pdfs');
        $pet->save();

        return response('Updated');
    }

    public function updateImage(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'image' => 'required|mimes:jpeg,jpg,png,gif'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()]);
        }

        $pet = Pets::where($this->ownerColumn(), Auth::user()->id)
            ->where('id', $request->input('petID'))
            ->first();
        if (!$pet) {
            return response()->json(['error' => 'Pet not found'], 404);
        }

        $pet->image_path = $request->file('image')->store('images');
        $pet->save();

        return response('Updated');
    }

    public function removePet($id)
    {
        $pet = Pets::where($this->ownerColumn(), Auth::user()->id)->where('id', $id)->first();

        if ($pet) {
            $pet->delete();
            Log::info('Pet deleted successfully', ['id' => $id, 'name' => $pet->name]);
            return ['result' => 'Done'];
        } else {
            Log::warning('Pet not found', ['id' => $id]);
            return ['result' => 'Pet not found'];
        }
    }


}
