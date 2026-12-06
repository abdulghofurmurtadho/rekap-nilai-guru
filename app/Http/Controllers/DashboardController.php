<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AssessmentComponent;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $userId = $user->id;

        $activeAcademicYear = AcademicYear::ownedBy($userId)
            ->where('is_active', true)
            ->first();

        $stats = [
            'classes_count' => Classroom::ownedBy($userId)->count(),
            'subjects_count' => Subject::ownedBy($userId)->count(),
            'students_count' => Student::ownedBy($userId)->whereHas('classroom')->count(),
            'components_count' => AssessmentComponent::ownedBy($userId)->whereHas('classroom')->whereHas('subject')->count(),
        ];

        $recentLogs = AuditLog::ownedBy($userId)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $profileComplete = filled($user->school_name)
            && filled($user->nip_nuptk)
            && filled($user->principal_name)
            && filled($user->principal_nip);

        return view('dashboard', compact(
            'user',
            'activeAcademicYear',
            'stats',
            'recentLogs',
            'profileComplete',
        ));
    }
}
