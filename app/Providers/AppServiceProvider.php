<?php

namespace App\Providers;

use App\Enums\SchoolRole;
use App\Models\User;
use App\Repositories\Attendance\AttendanceRepository;
use App\Repositories\Attendance\AttendanceRepositoryImplement;
use App\Repositories\AuditLog\AuditLogRepository;
use App\Repositories\AuditLog\AuditLogRepositoryImplement;
use App\Repositories\Calendar\CalendarRepository;
use App\Repositories\Calendar\CalendarRepositoryImplement;
use App\Repositories\Enrollment\EnrollmentRepository;
use App\Repositories\Enrollment\EnrollmentRepositoryImplement;
use App\Repositories\Grade\GradeRepository;
use App\Repositories\Grade\GradeRepositoryImplement;
use App\Repositories\Invitation\InvitationRepository;
use App\Repositories\Invitation\InvitationRepositoryImplement;
use App\Repositories\Landing\LandingRepository;
use App\Repositories\Landing\LandingRepositoryImplement;
use App\Repositories\MasterData\MasterDataRepository;
use App\Repositories\MasterData\MasterDataRepositoryImplement;
use App\Repositories\Member\MemberRepository;
use App\Repositories\Member\MemberRepositoryImplement;
use App\Repositories\Portal\PortalRepository;
use App\Repositories\Portal\PortalRepositoryImplement;
use App\Repositories\Report\ReportRepository;
use App\Repositories\Report\ReportRepositoryImplement;
use App\Repositories\ReportCard\ReportCardRepository;
use App\Repositories\ReportCard\ReportCardRepositoryImplement;
use App\Repositories\Schedule\ScheduleRepository;
use App\Repositories\Schedule\ScheduleRepositoryImplement;
use App\Repositories\TeacherAssignment\TeacherAssignmentRepository;
use App\Repositories\TeacherAssignment\TeacherAssignmentRepositoryImplement;
use App\Repositories\Tenant\TenantRepository;
use App\Repositories\Tenant\TenantRepositoryImplement;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MasterDataRepository::class, MasterDataRepositoryImplement::class);
        $this->app->bind(EnrollmentRepository::class, EnrollmentRepositoryImplement::class);
        $this->app->bind(TeacherAssignmentRepository::class, TeacherAssignmentRepositoryImplement::class);
        $this->app->bind(AttendanceRepository::class, AttendanceRepositoryImplement::class);
        $this->app->bind(GradeRepository::class, GradeRepositoryImplement::class);
        $this->app->bind(ReportRepository::class, ReportRepositoryImplement::class);
        $this->app->bind(TenantRepository::class, TenantRepositoryImplement::class);
        $this->app->bind(MemberRepository::class, MemberRepositoryImplement::class);
        $this->app->bind(AuditLogRepository::class, AuditLogRepositoryImplement::class);
        $this->app->bind(LandingRepository::class, LandingRepositoryImplement::class);
        $this->app->bind(InvitationRepository::class, InvitationRepositoryImplement::class);
        $this->app->bind(CalendarRepository::class, CalendarRepositoryImplement::class);
        $this->app->bind(ScheduleRepository::class, ScheduleRepositoryImplement::class);
        $this->app->bind(PortalRepository::class, PortalRepositoryImplement::class);
        $this->app->bind(ReportCardRepository::class, ReportCardRepositoryImplement::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Permission dihitung dari peran keanggotaan pada sekolah aktif
        // (TenantContext). Tanpa konteks sekolah, semua Gate gagal
        // (fail-closed) — route ber-middleware can: otomatis 403.
        Gate::define('school.manage', fn (User $user): bool => in_array(
            TenantContext::active()->role(), [SchoolRole::ADMIN, SchoolRole::STAFF], true));
        Gate::define('school.academic', fn (User $user): bool => in_array(
            TenantContext::active()->role(), [SchoolRole::ADMIN, SchoolRole::STAFF, SchoolRole::TEACHER], true));
        Gate::define('school.report', fn (User $user): bool => in_array(
            TenantContext::active()->role(), [SchoolRole::ADMIN, SchoolRole::STAFF], true));
        Gate::define('school.members', fn (User $user): bool => TenantContext::active()->role() === SchoolRole::ADMIN);
    }
}
