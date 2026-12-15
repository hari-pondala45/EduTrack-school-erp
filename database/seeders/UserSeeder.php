<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $sunrise = School::where('code', 'SPS')->firstOrFail();
        $greenValley = School::where('code', 'GVHS')->firstOrFail();

        $password = Hash::make('Password@123');

        // School A: Sunrise Public School
        User::updateOrCreate(
            ['email' => 'principal.sunrise@edutrack.test'],
            [
                'school_id' => $sunrise->id,
                'name' => 'Dr. Ananya Sharma',
                'password' => $password,
                'role' => UserRole::Principal,
                'email_verified_at' => now(),
            ]
        );

        $sunriseTeacherA = User::updateOrCreate(
            ['email' => 'teacher.sunrise@edutrack.test'],
            [
                'school_id' => $sunrise->id,
                'name' => 'Rajesh Verma',
                'password' => $password,
                'role' => UserRole::Teacher,
                'email_verified_at' => now(),
            ]
        );

        $sunriseTeacherB = User::updateOrCreate(
            ['email' => 'teacher2.sunrise@edutrack.test'],
            [
                'school_id' => $sunrise->id,
                'name' => 'Meera Nair',
                'password' => $password,
                'role' => UserRole::Teacher,
                'email_verified_at' => now(),
            ]
        );

        $sunriseClassA = SchoolClass::where('school_id', $sunrise->id)
            ->where('name', 'Grade 10 - Section A')
            ->firstOrFail();
        $sunriseClassB = SchoolClass::where('school_id', $sunrise->id)
            ->where('name', 'Grade 10 - Section B')
            ->firstOrFail();

        $sunriseTeacherA->assignedClasses()->sync([$sunriseClassA->id => ['school_id' => $sunrise->id]]);
        $sunriseTeacherB->assignedClasses()->sync([$sunriseClassB->id => ['school_id' => $sunrise->id]]);

        // School B: Green Valley High School
        User::updateOrCreate(
            ['email' => 'principal.greenvalley@edutrack.test'],
            [
                'school_id' => $greenValley->id,
                'name' => 'Mr. Vikram Reddy',
                'password' => $password,
                'role' => UserRole::Principal,
                'email_verified_at' => now(),
            ]
        );

        $gvTeacherA = User::updateOrCreate(
            ['email' => 'teacher.greenvalley@edutrack.test'],
            [
                'school_id' => $greenValley->id,
                'name' => 'Priya Kulkarni',
                'password' => $password,
                'role' => UserRole::Teacher,
                'email_verified_at' => now(),
            ]
        );

        $gvTeacherB = User::updateOrCreate(
            ['email' => 'teacher2.greenvalley@edutrack.test'],
            [
                'school_id' => $greenValley->id,
                'name' => 'Arjun Deshmukh',
                'password' => $password,
                'role' => UserRole::Teacher,
                'email_verified_at' => now(),
            ]
        );

        $gvClassA = SchoolClass::where('school_id', $greenValley->id)
            ->where('name', 'Grade 9 - Section A')
            ->firstOrFail();
        $gvClassB = SchoolClass::where('school_id', $greenValley->id)
            ->where('name', 'Grade 9 - Section B')
            ->firstOrFail();

        $gvTeacherA->assignedClasses()->sync([$gvClassA->id => ['school_id' => $greenValley->id]]);
        $gvTeacherB->assignedClasses()->sync([$gvClassB->id => ['school_id' => $greenValley->id]]);
    }
}
