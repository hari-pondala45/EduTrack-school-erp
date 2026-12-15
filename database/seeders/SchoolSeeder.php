<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\SchoolClass;
use Illuminate\Database\Seeder;

class SchoolSeeder extends Seeder
{
    public function run(): void
    {
        $sunrise = School::updateOrCreate(
            ['code' => 'SPS'],
            [
                'name' => 'Sunrise Public School',
                'city' => 'Bengaluru',
            ]
        );

        $greenValley = School::updateOrCreate(
            ['code' => 'GVHS'],
            [
                'name' => 'Green Valley High School',
                'city' => 'Hyderabad',
            ]
        );

        $classes = [
            ['school_id' => $sunrise->id, 'name' => 'Grade 10 - Section A', 'academic_year' => '2026-2027'],
            ['school_id' => $sunrise->id, 'name' => 'Grade 10 - Section B', 'academic_year' => '2026-2027'],
            ['school_id' => $greenValley->id, 'name' => 'Grade 9 - Section A', 'academic_year' => '2026-2027'],
            ['school_id' => $greenValley->id, 'name' => 'Grade 9 - Section B', 'academic_year' => '2026-2027'],
        ];

        foreach ($classes as $classData) {
            SchoolClass::updateOrCreate(
                [
                    'school_id' => $classData['school_id'],
                    'name' => $classData['name'],
                    'academic_year' => $classData['academic_year'],
                ],
                $classData
            );
        }
    }
}
