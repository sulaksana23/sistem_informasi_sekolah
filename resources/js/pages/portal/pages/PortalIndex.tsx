import { CalendarCheck2, CalendarX2, ClipboardList, GraduationCap, UserRound } from "lucide-react";
import { StatCard } from "@/components/common/stat-card";
import { Panel, SchoolPage } from "@/components/common/SchoolShared";
import { Alert, AlertDescription } from "@/components/ui/alert";
import { Badge } from "@/components/ui/badge";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

type Props = {
    linked: boolean;
    today: string;
    student?: {
        name: string; student_number: string; nisn: string | null;
        status_label: string; class_name: string | null; year_name: string | null;
    };
    attendance?: { total: number; present: number; sick: number; excused: number; absent: number };
    grades?: { subject: string | null; assessments: number; average: number | null; latest: string | null }[];
    schedule?: { id: number; day_label: string; starts_at: string; ends_at: string; subject: string | null; teacher: string | null; room: string | null }[];
};

/** Portal baca-saja untuk siswa/wali yang akunnya ditautkan ke data siswa. */
export default function PortalIndex({ linked, today, student, attendance, grades = [], schedule = [] }: Props) {
    if (!linked || !student || !attendance) {
        return (
            <SchoolPage title="Portal Siswa" description="Ringkasan kehadiran, nilai, dan jadwal siswa.">
                <Alert variant="info">
                    <UserRound />
                    <AlertDescription>
                        Akun Anda belum ditautkan ke data siswa. Minta administrator sekolah menautkan akun Anda pada
                        halaman Data Siswa (kolom “Akun portal”) untuk melihat kehadiran, nilai, dan jadwal.
                    </AlertDescription>
                </Alert>
            </SchoolPage>
        );
    }

    const grouped = new Map<string, NonNullable<Props["schedule"]>>();
    for (const row of schedule) {
        const list = grouped.get(row.day_label) ?? [];
        list.push(row);
        grouped.set(row.day_label, list);
    }

    return (
        <SchoolPage
            title="Portal Siswa"
            description={`Ringkasan ${student.name}${student.class_name ? ` · ${student.class_name}` : ""}${student.year_name ? ` · ${student.year_name}` : ""}.`}
        >
                <Panel>
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="space-y-1">
                            <h2 className="text-lg font-semibold text-secondary-foreground">{student.name}</h2>
                            <p className="text-sm text-muted-foreground">
                                NIS {student.student_number}
                                {student.nisn ? ` · NISN ${student.nisn}` : ""}
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="success-outline">{student.status_label}</Badge>
                            {student.class_name && <Badge variant="outline">{student.class_name}</Badge>}
                            <span className="text-xs text-muted-foreground">Per {today}</span>
                        </div>
                    </div>
                </Panel>

                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard title="Catatan absensi" value={attendance.total} icon={CalendarCheck2} tone="neutral" subtitle="Tahun ajaran ini" />
                    <StatCard title="Hadir" value={attendance.present} icon={GraduationCap} tone="success" subtitle="Status hadir" />
                    <StatCard title="Sakit / izin" value={attendance.sick + attendance.excused} icon={CalendarX2} tone="warning" subtitle="Sakit dan izin" />
                    <StatCard title="Alpa" value={attendance.absent} icon={CalendarX2} tone="destructive" subtitle="Tanpa keterangan" />
                </div>

                <Panel title="Nilai per mata pelajaran" description={`${grades.length} mata pelajaran memiliki nilai.`}>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Mata pelajaran</TableHead>
                                <TableHead>Jumlah asesmen</TableHead>
                                <TableHead>Rata-rata</TableHead>
                                <TableHead>Asesmen terakhir</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {grades.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={4} className="py-10 text-center text-muted-foreground">
                                        Belum ada nilai yang dipublikasikan.
                                    </TableCell>
                                </TableRow>
                            ) : grades.map((row) => (
                                <TableRow key={row.subject ?? "tanpa-mapel"}>
                                    <TableCell className="font-medium">{row.subject ?? "—"}</TableCell>
                                    <TableCell className="tabular-nums">{row.assessments}</TableCell>
                                    <TableCell className="tabular-nums">
                                        {row.average === null ? "—" : `${Number(row.average).toFixed(2)}%`}
                                    </TableCell>
                                    <TableCell>{row.latest ?? "—"}</TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                    <p className="mt-3 text-xs text-muted-foreground">
                        Rata-rata menormalisasi setiap nilai terhadap nilai maksimum asesmennya.
                    </p>
                </Panel>

                <Panel title="Jadwal pelajaran" description={`${schedule.length} jam pelajaran.`}>
                    {grouped.size === 0 ? (
                        <p className="py-8 text-center text-sm text-muted-foreground">
                            <ClipboardList className="mx-auto mb-2 size-5" aria-hidden="true" />
                            Belum ada jadwal untuk kelas ini.
                        </p>
                    ) : [...grouped.entries()].map(([day, rows]) => (
                        <div key={day} className="mb-5 last:mb-0">
                            <h3 className="mb-2 text-sm font-semibold text-secondary-foreground">{day}</h3>
                            <ul className="space-y-1.5">
                                {rows.map((row) => (
                                    <li key={row.id} className="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-sm border border-border px-3 py-2 text-sm">
                                        <span className="tabular-nums text-muted-foreground">{row.starts_at}–{row.ends_at}</span>
                                        <span className="font-medium">{row.subject ?? "—"}</span>
                                        {row.teacher && <span className="text-muted-foreground">· {row.teacher}</span>}
                                        {row.room && <span className="text-muted-foreground">· Ruang {row.room}</span>}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </Panel>
        </SchoolPage>
    );
}
