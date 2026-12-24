<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Services\SchoolContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SchoolRegistrationCodeController extends Controller
{
    public function show(Request $request, SchoolContext $context): View
    {
        $school = DB::transaction(function () use ($request, $context): School {
            $school = School::query()->lockForUpdate()->findOrFail($context->activeSchoolIdFor($request->user()));
            if (! $school->registration_code) {
                do {
                    $code = strtoupper('EDUJA-'.substr(bin2hex(random_bytes(4)), 0, 8));
                } while (School::where('registration_code', $code)->exists());

                $school->update(['registration_code' => $code]);
            }

            return $school;
        });

        return view('pages.school.registration-code', [
            'title' => 'Kode Registrasi Sekolah',
            'school' => $school,
        ]);
    }
}
