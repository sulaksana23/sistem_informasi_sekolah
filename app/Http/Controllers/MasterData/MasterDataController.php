<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\CatalogRequest;
use App\Http\Requests\School\ImportStudentsRequest;
use App\Http\Requests\School\UpdateSchoolProfileRequest;
use App\Services\MasterData\MasterDataService;
use App\Support\SchoolClock;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MasterDataController extends Controller
{
    public function dashboard()
    {
        return Inertia::render('school/pages/SchoolDashboard', ['stats' => MasterDataService::dashboard()]);
    }

    public function masterData()
    {
        return Inertia::render('school/pages/SchoolMasterData', [
            'sections' => MasterDataService::masterDataOverview(),
        ]);
    }

    public function profile()
    {
        return Inertia::render('school/pages/SchoolProfile', [
            'profile' => MasterDataService::profile(),
        ]);
    }

    public function updateProfile(UpdateSchoolProfileRequest $request)
    {
        MasterDataService::updateProfile($request->validated());

        return to_route('school.profile.index')->with('success', 'Profil sekolah berhasil diperbarui.');
    }

    public function catalog(Request $request, string $section)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return Inertia::render('school/pages/SchoolCatalog', MasterDataService::catalog($section, $filters['search'] ?? null));
    }

    public function storeCatalog(CatalogRequest $request, string $section)
    {
        MasterDataService::saveCatalog($section, null, $request->validated());

        return to_route($this->catalogRoute($section))->with('success', 'Data berhasil ditambahkan.');
    }

    public function updateCatalog(CatalogRequest $request, string $section, int $id)
    {
        MasterDataService::saveCatalog($section, $id, $request->validated());

        return to_route($this->catalogRoute($section))->with('success', 'Data berhasil diperbarui.');
    }

    public function destroyCatalog(string $section, int $id)
    {
        MasterDataService::deleteCatalog($section, $id);

        return to_route($this->catalogRoute($section))->with('success', 'Data berhasil dihapus.');
    }

    public function archiveCatalog(Request $request, string $section)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return Inertia::render('school/pages/SchoolCatalogArchive', MasterDataService::catalogArchive($section, $filters['search'] ?? null));
    }

    public function restoreCatalog(string $section, int $id)
    {
        MasterDataService::restoreCatalog($section, $id);

        return to_route('school.catalog.archive', ['section' => $section])->with('success', 'Data berhasil dipulihkan.');
    }

    public function exportStudents()
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, MasterDataService::studentImportHeaders(), ',', '"', '');
            foreach (MasterDataService::studentExportRows() as $row) {
                fputcsv($handle, $row, ',', '"', '');
            }
            fclose($handle);
        }, 'data-siswa-'.SchoolClock::today().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function studentImportTemplate()
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, MasterDataService::studentImportHeaders(), ',', '"', '');
            fputcsv($handle, ['S-0001', '0012345678', 'Budi Santoso', 'male', '2010-01-31', '08123456789', 'Jl. Contoh No. 1', 'active'], ',', '"', '');
            fclose($handle);
        }, 'template-impor-siswa.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importStudents(ImportStudentsRequest $request)
    {
        $imported = MasterDataService::importStudents($request->file('file'));

        return to_route('school.students.index')->with('success', "{$imported} siswa berhasil diimpor.");
    }

    private function catalogRoute(string $section): string
    {
        return match ($section) {
            'students' => 'school.students.index', 'teachers' => 'school.teachers.index',
            'classes' => 'school.classes.index', 'subjects' => 'school.subjects.index',
            'academic-years' => 'school.academic-years.index', default => abort(404),
        };
    }
}
