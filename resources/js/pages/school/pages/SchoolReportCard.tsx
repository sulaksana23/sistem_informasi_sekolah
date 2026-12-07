import { router } from "@inertiajs/react";
import { route } from "ziggy-js";
import { ArrowLeft, Download, Printer } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Panel, SchoolPage, type SelectOption } from "@/components/common/SchoolShared";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

type Assessment = {
    name: string; date: string | null; score: number | null; max_score: number | null;
    percentage: number | null; note: string | null;
};
type SubjectRow = { subject: string | null; subject_code: string | null; average: number | null; assessments: Assessment[] };
type Props = {
    school: { name: string | null; npsn: string | null; address: string | null; phone: string | null; email: string | null; website: string | null; headmaster_name: string | null };
    student: { id: number; name: string; student_number: string; nisn: string | null; gender_label: string; birth_date: string | null; status_label: string; address: string | null };
    years: SelectOption[]; selected_year: number | null; year_name: string | null; class_name: string | null;
    homeroom_teacher: string | null; enrolled: boolean;
    attendance: { present: number; sick: number; excused: number; absent: number; total: number } | null;
    subjects: SubjectRow[];
    summary: { name: string | null; average: number | null; rank: number | null; class_size: number | null } | null;
    generated_at: string;
};

/** Cegah formula injection saat CSV dibuka di Excel/Sheets. */
const csvSafe = (value: unknown) => {
    const text = value === null || value === undefined ? "" : String(value);
    return /^[=+\-@\t\r]/.test(text) ? `'${text}` : text;
};

export default function SchoolReportCard(props: Props) {
    const changeYear = (value: string) => router.get(
        route("school.report-card.show", { id: props.student.id }),
        { academic_year_id: value || undefined },
        { preserveScroll: true, replace: true },
    );

    const downloadCsv = () => {
        const rows: unknown[][] = [
            ["Rapor Siswa"],
            ["Sekolah", props.school.name ?? ""],
            ["Nama", props.student.name],
            ["NIS", props.student.student_number],
            ["NISN", props.student.nisn ?? ""],
            ["Kelas", props.class_name ?? ""],
            ["Tahun ajaran", props.year_name ?? ""],
            ["Wali kelas", props.homeroom_teacher ?? ""],
            [],
            ["Mata pelajaran", "Asesmen", "Tanggal", "Nilai", "Nilai maks.", "Persentase", "Rata-rata mapel"],
        ];
        for (const subject of props.subjects) {
            subject.assessments.forEach((assessment, index) => {
                rows.push([
                    index === 0 ? subject.subject ?? "" : "",
                    assessment.name, assessment.date ?? "",
                    assessment.score ?? "", assessment.max_score ?? "",
                    assessment.percentage ?? "",
                    index === 0 ? subject.average ?? "" : "",
                ]);
            });
        }
        if (props.attendance) {
            rows.push([], ["Kehadiran", "Hadir", "Sakit", "Izin", "Alpa", "Total"],
                ["", props.attendance.present, props.attendance.sick, props.attendance.excused, props.attendance.absent, props.attendance.total]);
        }
        const csv = rows.map((row) => row.map((value) => `"${csvSafe(value).replace(/"/g, '""')}"`).join(",")).join("\r\n");
        const url = URL.createObjectURL(new Blob(["\ufeff", csv], { type: "text/csv;charset=utf-8" }));
        const link = document.createElement("a");
        link.href = url;
        link.download = `rapor-${props.student.student_number}.csv`;
        link.click();
        URL.revokeObjectURL(url);
    };

    return (
        <SchoolPage
            title={`Rapor ${props.student.name}`}
            description="Rekap nilai, kehadiran, dan peringkat kelas pada satu tahun ajaran."
            actions={
                <div className="flex flex-wrap gap-2 print:hidden">
                    <Button type="button" variant="outline" onClick={() => router.get(route("school.students.index"))}>
                        <ArrowLeft aria-hidden="true" />
                        Data siswa
                    </Button>
                    <Button type="button" variant="outline" onClick={downloadCsv}>
                        <Download aria-hidden="true" />
                        Unduh CSV
                    </Button>
                    <Button type="button" onClick={() => window.print()}>
                        <Printer aria-hidden="true" />
                        Cetak
                    </Button>
                </div>
            }
        >
            <Panel
                title="Identitas"
                actions={
                    <div className="w-48 print:hidden">
                        <Select value={String(props.selected_year ?? "")} onValueChange={changeYear}>
                            <SelectTrigger aria-label="Tahun ajaran"><SelectValue placeholder="Tahun ajaran" /></SelectTrigger>
                            <SelectContent>
                                {props.years.map((year) => (
                                    <SelectItem key={year.value} value={String(year.value)}>{year.label}</SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                }
            >
                <dl className="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2 xl:grid-cols-3">
                    <Field label="Sekolah" value={props.school.name} />
                    <Field label="Nama siswa" value={props.student.name} />
                    <Field label="NIS / NISN" value={`${props.student.student_number}${props.student.nisn ? ` / ${props.student.nisn}` : ""}`} />
                    <Field label="Kelas" value={props.class_name} />
                    <Field label="Tahun ajaran" value={props.year_name} />
                    <Field label="Wali kelas" value={props.homeroom_teacher} />
                    <Field label="Jenis kelamin" value={props.student.gender_label} />
                    <Field label="Tanggal lahir" value={props.student.birth_date} />
                    <Field label="Status" value={props.student.status_label} />
                </dl>
            </Panel>

            {!props.enrolled ? (
                <Panel title="Belum ada penempatan">
                    <p className="py-8 text-center text-sm text-muted-foreground">
                        Siswa ini belum ditempatkan pada tahun ajaran terpilih, sehingga rapor belum tersedia.
                    </p>
                </Panel>
            ) : (
                <>
                    <Panel title="Rekap" description={`Dibuat ${props.generated_at}`}>
                        <div className="grid gap-4 text-sm sm:grid-cols-2 xl:grid-cols-4">
                            <Field label="Rata-rata nilai" value={props.summary?.average === null || props.summary === null ? "—" : `${Number(props.summary.average).toFixed(2)}%`} />
                            <Field label="Peringkat kelas" value={props.summary?.rank ? `${props.summary.rank} dari ${props.summary.class_size}` : "—"} />
                            <Field label="Kehadiran" value={props.attendance ? `${props.attendance.present} dari ${props.attendance.total} catatan` : "—"} />
                            <Field label="Tanpa keterangan" value={props.attendance ? `${props.attendance.absent} kali alpa` : "—"} />
                        </div>
                    </Panel>

                    <Panel title="Nilai per mata pelajaran" description={`${props.subjects.length} mata pelajaran memiliki nilai.`}>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Mata pelajaran</TableHead>
                                    <TableHead>Asesmen</TableHead>
                                    <TableHead>Tanggal</TableHead>
                                    <TableHead className="text-right">Nilai</TableHead>
                                    <TableHead className="text-right">%</TableHead>
                                    <TableHead className="text-right">Rata-rata mapel</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {props.subjects.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={6} className="py-10 text-center text-muted-foreground">
                                            Belum ada nilai pada tahun ajaran ini.
                                        </TableCell>
                                    </TableRow>
                                ) : props.subjects.flatMap((subject) => subject.assessments.map((assessment, index) => (
                                    <TableRow key={`${subject.subject_code}-${assessment.name}-${assessment.date}-${index}`}>
                                        <TableCell className="font-medium">{index === 0 ? subject.subject ?? "—" : ""}</TableCell>
                                        <TableCell>{assessment.name}</TableCell>
                                        <TableCell className="tabular-nums">{assessment.date ?? "—"}</TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {assessment.score === null ? "—" : `${assessment.score} / ${assessment.max_score ?? "—"}`}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {assessment.percentage === null ? "—" : Number(assessment.percentage).toFixed(2)}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums font-medium">
                                            {index === 0 ? (subject.average === null ? "—" : Number(subject.average).toFixed(2)) : ""}
                                        </TableCell>
                                    </TableRow>
                                )))}
                            </TableBody>
                        </Table>
                    </Panel>

                    {props.attendance && (
                        <Panel title="Kehadiran" description="Rekap seluruh catatan absensi pada tahun ajaran ini.">
                            <div className="grid gap-4 text-sm sm:grid-cols-2 xl:grid-cols-4">
                                <Field label="Hadir" value={String(props.attendance.present)} />
                                <Field label="Sakit" value={String(props.attendance.sick)} />
                                <Field label="Izin" value={String(props.attendance.excused)} />
                                <Field label="Alpa" value={String(props.attendance.absent)} />
                            </div>
                        </Panel>
                    )}

                    <div className="grid gap-6 text-sm sm:grid-cols-2">
                        <div className="space-y-10 pt-6 text-center">
                            <p>Wali kelas</p>
                            <p className="font-medium underline decoration-dotted underline-offset-4">{props.homeroom_teacher ?? "…"}</p>
                        </div>
                        <div className="space-y-10 pt-6 text-center">
                            <p>Kepala sekolah</p>
                            <p className="font-medium underline decoration-dotted underline-offset-4">{props.school.headmaster_name ?? "…"}</p>
                        </div>
                    </div>
                </>
            )}
        </SchoolPage>
    );
}

function Field({ label, value }: { label: string; value: string | null | undefined }) {
    return (
        <div>
            <dt className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">{label}</dt>
            <dd className="mt-0.5">{value ?? "—"}</dd>
        </div>
    );
}
