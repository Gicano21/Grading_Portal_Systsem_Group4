<?php

namespace App\Controllers;

use App\Libraries\PortalData;

class StudentController extends BaseController
{
    public function grades()
    {
        $user = auth()->user();
        $student = db_connect()->table('students')
            ->where('student_id', $user->role_id)
            ->get()
            ->getRowArray();

        $portal = new PortalData();

        return view('student/grades', [
            'student' => $student,
            'grades'  => $portal->studentGrades((int) $user->role_id),
            'enrollment' => $portal->studentCurrentEnrollment((int) $user->role_id),
        ]);
    }
}
