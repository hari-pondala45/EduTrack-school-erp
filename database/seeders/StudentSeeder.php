<?php

namespace Database\Seeders;

use App\Models\AiOutreachLog;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentMark;
use App\Models\User;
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
                    ['admission_number' => 'SPS-10A-001', 'name' => 'Ravi Kumar', 'parent_name' => 'Suresh Kumar', 'parent_phone' => '+91 98450-10101'],
                    ['admission_number' => 'SPS-10A-002', 'name' => 'Sneha Patel', 'parent_name' => 'Kiran Patel', 'parent_phone' => '+91 98450-10102'],
                    ['admission_number' => 'SPS-10A-003', 'name' => 'Aarav Menon', 'parent_name' => 'Deepak Menon', 'parent_phone' => '+91 98450-10103'],
                    ['admission_number' => 'SPS-10A-004', 'name' => 'Diya Krishnan', 'parent_name' => 'Latha Krishnan', 'parent_phone' => '+91 98450-10104'],
                    ['admission_number' => 'SPS-10A-005', 'name' => 'Kabir Joshi', 'parent_name' => 'Rakesh Joshi', 'parent_phone' => '+91 98450-10105'],
                    ['admission_number' => 'SPS-10A-006', 'name' => 'Ishaan Gupta', 'parent_name' => 'Manoj Gupta', 'parent_phone' => '+91 98450-10106'],
                ],
            ],
            [
                'school' => $sunrise,
                'class_name' => 'Grade 10 - Section B',
                'students' => [
                    ['admission_number' => 'SPS-10B-001', 'name' => 'Nisha Rao', 'parent_name' => 'Prakash Rao', 'parent_phone' => '+91 98450-10201'],
                    ['admission_number' => 'SPS-10B-002', 'name' => 'Rohan Malhotra', 'parent_name' => 'Amit Malhotra', 'parent_phone' => '+91 98450-10202'],
                    ['admission_number' => 'SPS-10B-003', 'name' => 'Anjali Iyer', 'parent_name' => 'Sundar Iyer', 'parent_phone' => '+91 98450-10203'],
                    ['admission_number' => 'SPS-10B-004', 'name' => 'Siddharth Bose', 'parent_name' => 'Subrata Bose', 'parent_phone' => '+91 98450-10204'],
                    ['admission_number' => 'SPS-10B-005', 'name' => 'Tanvi Desai', 'parent_name' => 'Nitin Desai', 'parent_phone' => '+91 98450-10205'],
                    ['admission_number' => 'SPS-10B-006', 'name' => 'Devansh Kapoor', 'parent_name' => 'Vivek Kapoor', 'parent_phone' => '+91 98450-10206'],
                ],
            ],
            [
                'school' => $greenValley,
                'class_name' => 'Grade 9 - Section A',
                'students' => [
                    ['admission_number' => 'GVHS-9A-001', 'name' => 'Karthik Chowdary', 'parent_name' => 'Venkatesh Chowdary', 'parent_phone' => '+91 99001-20101'],
                    ['admission_number' => 'GVHS-9A-002', 'name' => 'Lakshmi Narayan', 'parent_name' => 'Srinivas Narayan', 'parent_phone' => '+91 99001-20102'],
                    ['admission_number' => 'GVHS-9A-003', 'name' => 'Varun Srinivas', 'parent_name' => 'Ramesh Srinivas', 'parent_phone' => '+91 99001-20103'],
                    ['admission_number' => 'GVHS-9A-004', 'name' => 'Pooja Hegde', 'parent_name' => 'Mohan Hegde', 'parent_phone' => '+91 99001-20104'],
                    ['admission_number' => 'GVHS-9A-005', 'name' => 'Nikhil Varma', 'parent_name' => 'Sanjay Varma', 'parent_phone' => '+91 99001-20105'],
                    ['admission_number' => 'GVHS-9A-006', 'name' => 'Harini Teja', 'parent_name' => 'Padma Teja', 'parent_phone' => '+91 99001-20106'],
                ],
            ],
            [
                'school' => $greenValley,
                'class_name' => 'Grade 9 - Section B',
                'students' => [
                    ['admission_number' => 'GVHS-9B-001', 'name' => 'Aditi Kulkarni', 'parent_name' => 'Madhav Kulkarni', 'parent_phone' => '+91 99001-20201'],
                    ['admission_number' => 'GVHS-9B-002', 'name' => 'Pranav Saxena', 'parent_name' => 'Alok Saxena', 'parent_phone' => '+91 99001-20202'],
                    ['admission_number' => 'GVHS-9B-003', 'name' => 'Meghna Singh', 'parent_name' => 'Rajeev Singh', 'parent_phone' => '+91 99001-20203'],
                    ['admission_number' => 'GVHS-9B-004', 'name' => 'Yashwant Rao', 'parent_name' => 'Gopal Rao', 'parent_phone' => '+91 99001-20204'],
                    ['admission_number' => 'GVHS-9B-005', 'name' => 'Kavya Bhargava', 'parent_name' => 'Shashi Bhargava', 'parent_phone' => '+91 99001-20205'],
                    ['admission_number' => 'GVHS-9B-006', 'name' => 'Omkar Naik', 'parent_name' => 'Pravin Naik', 'parent_phone' => '+91 99001-20206'],
                ],
            ],
        ];

        $subjects = ['Mathematics', 'Science', 'English', 'Social Studies'];

        foreach ($roster as $groupIndex => $group) {
            $class = SchoolClass::where('school_id', $group['school']->id)
                ->where('name', $group['class_name'])
                ->firstOrFail();

            foreach ($group['students'] as $studentIndex => $studentData) {
                $student = Student::updateOrCreate(
                    [
                        'school_id' => $group['school']->id,
                        'admission_number' => $studentData['admission_number'],
                    ],
                    [
                        'class_id' => $class->id,
                        'name' => $studentData['name'],
                        'parent_name' => $studentData['parent_name'],
                        'parent_phone' => $studentData['parent_phone'],
                    ]
                );

                foreach ($subjects as $subIndex => $subject) {
                    $score = 68 + (($groupIndex * 7 + $studentIndex * 5 + $subIndex * 4) % 29);

                    StudentMark::updateOrCreate(
                        [
                            'school_id' => $student->school_id,
                            'student_id' => $student->id,
                            'subject' => $subject,
                            'exam_term' => 'Mid-Term 2026',
                        ],
                        [
                            'class_id' => $student->class_id,
                            'marks_obtained' => $score,
                            'max_marks' => 100,
                        ]
                    );
                }
            }
        }

        // Seed 2 realistic demo AI Outreach Logs (one per school)
        $spsTeacher = User::where('email', 'teacher.sunrise@edutrack.test')->first();
        $kabir = Student::where('admission_number', 'SPS-10A-005')->first();
        if ($spsTeacher && $kabir && ! AiOutreachLog::where('student_id', $kabir->id)->exists()) {
            AiOutreachLog::create([
                'school_id' => $sunrise->id,
                'student_id' => $kabir->id,
                'initiated_by' => $spsTeacher->id,
                'channel' => 'ai_call',
                'attendance_status' => 'Absent',
                'message_content' => 'Hello Mr. Rakesh Joshi, this is EduTrack AI calling from Sunrise Public School regarding Kabir Joshi (Grade 10 - Section A). Kabir is marked Absent today.',
                'call_transcript' => "AI: Good morning Mr. Rakesh Joshi, calling from Sunrise Public School.\nParent: Good morning, yes?\nAI: Kabir Joshi was marked Absent today. His current Mid-Term average is 82%. Everything okay?\nParent: Yes, he has a mild seasonal fever today and will return tomorrow.",
                'parent_response' => 'Parent confirmed mild seasonal fever; student will resume classes tomorrow.',
                'outcome' => 'Answered',
                'responded_at' => now()->subHours(2),
            ]);
        }

        $gvTeacher = User::where('email', 'teacher.greenvalley@edutrack.test')->first();
        $karthik = Student::where('admission_number', 'GVHS-9A-001')->first();
        if ($gvTeacher && $karthik && ! AiOutreachLog::where('student_id', $karthik->id)->exists()) {
            AiOutreachLog::create([
                'school_id' => $greenValley->id,
                'student_id' => $karthik->id,
                'initiated_by' => $gvTeacher->id,
                'channel' => 'message',
                'attendance_status' => 'Absent',
                'message_content' => 'Dear Mr. Venkatesh Chowdary, Karthik Chowdary (Grade 9 - Section A) was marked Absent at Green Valley High School. Please reply with reason or medical note.',
                'parent_response' => 'Parent replied: Medical appointment in the morning; submitted slip.',
                'outcome' => 'Sent',
                'responded_at' => now()->subHours(1),
            ]);
        }
    }
}
