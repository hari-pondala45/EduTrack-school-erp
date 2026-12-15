<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $sunrise = School::where('code', 'SPS')->firstOrFail();
        $greenValley = School::where('code', 'GVHS')->firstOrFail();

        $roster = [
            [
                'school' => $sunrise,
                'class_name' => 'Grade 10 - Section A',
                'students' => [
                    ['admission_number' => 'SPS-10A-001', 'name' => 'Ravi Kumar'],
                    ['admission_number' => 'SPS-10A-002', 'name' => 'Sneha Patel'],
                    ['admission_number' => 'SPS-10A-003', 'name' => 'Aarav Menon'],
                    ['admission_number' => 'SPS-10A-004', 'name' => 'Diya Krishnan'],
                    ['admission_number' => 'SPS-10A-005', 'name' => 'Kabir Joshi'],
                    ['admission_number' => 'SPS-10A-006', 'name' => 'Ishaan Gupta'],
                ],
            ],
            [
                'school' => $sunrise,
                'class_name' => 'Grade 10 - Section B',
                'students' => [
                    ['admission_number' => 'SPS-10B-001', 'name' => 'Nisha Rao'],
                    ['admission_number' => 'SPS-10B-002', 'name' => 'Rohan Malhotra'],
                    ['admission_number' => 'SPS-10B-003', 'name' => 'Anjali Iyer'],
                    ['admission_number' => 'SPS-10B-004', 'name' => 'Siddharth Bose'],
                    ['admission_number' => 'SPS-10B-005', 'name' => 'Tanvi Desai'],
                    ['admission_number' => 'SPS-10B-006', 'name' => 'Devansh Kapoor'],
                ],
            ],
            [
                'school' => $greenValley,
                'class_name' => 'Grade 9 - Section A',
                'students' => [
                    ['admission_number' => 'GVHS-9A-001', 'name' => 'Karthik Chowdary'],
                    ['admission_number' => 'GVHS-9A-002', 'name' => 'Lakshmi Narayan'],
                    ['admission_number' => 'GVHS-9A-003', 'name' => 'Varun Srinivas'],
                    ['admission_number' => 'GVHS-9A-004', 'name' => 'Pooja Hegde'],
                    ['admission_number' => 'GVHS-9A-005', 'name' => 'Nikhil Varma'],
                    ['admission_number' => 'GVHS-9A-006', 'name' => 'Harini Teja'],
                ],
            ],
            [
                'school' => $greenValley,
                'class_name' => 'Grade 9 - Section B',
                'students' => [
                    ['admission_number' => 'GVHS-9B-001', 'name' => 'Aditi Kulkarni'],
                    ['admission_number' => 'GVHS-9B-002', 'name' => 'Pranav Saxena'],
                    ['admission_number' => 'GVHS-9B-003', 'name' => 'Meghna Singh'],
                    ['admission_number' => 'GVHS-9B-004', 'name' => 'Yashwant Rao'],
                    ['admission_number' => 'GVHS-9B-005', 'name' => 'Kavya Bhargava'],
                    ['admission_number' => 'GVHS-9B-006', 'name' => 'Omkar Naik'],
                ],
            ],
        ];

        foreach ($roster as $group) {
            $class = SchoolClass::where('school_id', $group['school']->id)
                ->where('name', $group['class_name'])
                ->firstOrFail();

            foreach ($group['students'] as $studentData) {
                Student::updateOrCreate(
                    [
                        'school_id' => $group['school']->id,
                        'admission_number' => $studentData['admission_number'],
                    ],
                    [
                        'class_id' => $class->id,
                        'name' => $studentData['name'],
                    ]
                );
            }
        }
    }
}
