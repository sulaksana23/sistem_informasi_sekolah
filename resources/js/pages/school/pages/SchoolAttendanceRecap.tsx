import { router } from "@inertiajs/react";
import { route } from "ziggy-js";
import { CalendarRange, Download, Printer } from "lucide-react";
import { useState } from "react";
import { StatCard } from "@/components/common/stat-card";
import { Panel, SchoolPage, type SelectOption } from "@/components/common/SchoolShared";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

type RecapRow = {
    enrollment_id: number; student_number: string; student_name: string;
    present: number; sick: number; excused: number; absent: number;
    recorded: number; attendance_rate: number | null;
};
type Props = {
    years: SelectOption[]; classes: SelectOption[]; selected_year: number | null;
    selected_class: number | null; selected_month: string;
    rows: RecapRow[]; days_recorded: number;
    totals: { present: number; sick: number; excused: number; absent: number };
};

const EMPTY_VALUE = "__empty";
const csvSafe = (value: unknown) => {
    const text = value === null || value === undefined ? "" : String(value);
    return /^[=+\-@\t\r]/.test(text) ? `'${text}` : text;
};

export default function SchoolAttendanceRecap(props: Props) {
    const [year, setYear] = useState(String(props.selected_year ?? ""));
    const [schoolClass, setSchoolClass] = useState(String(props.selected_class ?? ""));
    const [month, setMonth] = useState(props.selected_month);

    const apply = () => router.get(route("school.attendance.recap"), {
        academic_year_id: year || undefined,
        school_class_id: schoolClass || undefined,
        month: month || undefined,
    }, { preserveScroll: true, replace: true });

    const downloadCsv = () => {
        const rows: unknown[][] = [
            ["Rekap Absensi", `Bulan ${props.selected_month}`],
            ["NIS", "Nama siswa", "Hadir", "Sakit", "Izin", "Alpa", "Catatan", "Kehadiran (%)"],
            ...props.rows.map((row) => [
                row.student_number, row.student_name, row.present, row.sick, row.excused,
                row.absent, row.recorded, row.attendance_rate ?? "",
            ]),
        ];
        const csv = rows.map((row) => row.map((value) => `"${csvSafe(value).replace(/"/g, '""')}"`).join(",")).join("\r\n");
        const url = URL.createObjectURL(new Blob(["\ufeff", csv], { type: "text/csv;charset=utf-8" }));
        const link = document.createElement("a");
        link.href = url;
        link.download = `rekap-absensi-${props.selected_month}.csv`;
        link.click();
        URL.revokeObjectURL(url);
    };

    return (
        <SchoolPage
            title="Rekap Absensi"
            description="Jumlah kehadiran tiap siswa pada satu bulan, beserta hari yang sudah tercatat."
            actions={
                <div className="flex flex-wrap gap-2 print:hidden">
                    <Button type="button" variant="outline" onClick={downloadCsv} disabled={props.rows.length === 0}>
                        <Download aria-hidden="true" />
                        Unduh CSV
                    </Button>
                    <Button type="button" variant="outline" onClick={() => window.print()}>
                        <Printer aria-hidden="true" />
                        Cetak
                    </Button>
                </div>
            }
        >
            <Panel title="Filter" description="Pilih tahun ajaran, kelas, dan bulan.">
                <div className="grid gap-4 md:grid-cols-[1fr_1fr_1fr_auto] md:items-end">
                    <div className="grid gap-1.5">
                        <Label htmlFor="recap-year">Tahun ajaran</Label>
                        <Select value={year || EMPTY_VALUE} onValueChange={(value) => setYear(value === EMPTY_VALUE ? "" : value)}>
                            <SelectTrigger id="recap-year" className="w-full"><SelectValue placeholder="Pilih tahun ajaran" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value={EMPTY_VALUE}>—</SelectItem>
                                {props.years.map((item) => <SelectItem key={item.value} value={String(item.value)}>{item.label}</SelectItem>)}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="recap-class">Kelas</Label>
                        <Select value={schoolClass || EMPTY_VALUE} onValueChange={(value) => setSchoolClass(value === EMPTY_VALUE ? "" : value)}>
                            <SelectTrigger id="recap-class" className="w-full"><SelectValue placeholder="Pilih kelas" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value={EMPTY_VALUE}>—</SelectItem>
                                {props.classes.map((item) => <SelectItem key={item.value} value={String(item.value)}>{item.label}</SelectItem>)}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="recap-month">Bulan</Label>
                        <Input id="recap-month" type="month" value={month} onChange={(event) => setMonth(event.target.value)} />
                    </div>
                    <Button type="button" variant="outline" onClick={apply}>Tampilkan</Button>
                </div>
            </Panel>

            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard title="Hadir" value={props.totals.present} icon={CalendarRange} tone="success" subtitle={`Bulan ${props.selected_month}`} />
                <StatCard title="Sakit" value={props.totals.sick} icon={CalendarRange} tone="warning" subtitle="Dengan surat" />
                <StatCard title="Izin" value={props.totals.excused} icon={CalendarRange} tone="info" subtitle="Dengan keterangan" />
                <StatCard title="Alpa" value={props.totals.absent} icon={CalendarRange} tone="destructive" subtitle="Tanpa keterangan" />
            </div>

            <Panel
                title="Rincian per siswa"
                description={`${props.rows.length} siswa · ${props.days_recorded} hari tercatat pada bulan ini.`}
            >
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>NIS</TableHead>
                            <TableHead>Nama siswa</TableHead>
                            <TableHead className="text-right">Hadir</TableHead>
                            <TableHead className="text-right">Sakit</TableHead>
                            <TableHead className="text-right">Izin</TableHead>
                            <TableHead className="text-right">Alpa</TableHead>
                            <TableHead className="text-right">Catatan</TableHead>
                            <TableHead className="text-right">Kehadiran</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {props.rows.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={8} className="py-10 text-center text-muted-foreground">
                                    Belum ada siswa atau catatan absensi pada filter ini.
                                </TableCell>
                            </TableRow>
                        ) : props.rows.map((row) => (
                            <TableRow key={row.enrollment_id}>
                                <TableCell className="tabular-nums text-muted-foreground">{row.student_number}</TableCell>
                                <TableCell className="font-medium">{row.student_name}</TableCell>
                                <TableCell className="text-right tabular-nums">{row.present}</TableCell>
                                <TableCell className="text-right tabular-nums">{row.sick}</TableCell>
                                <TableCell className="text-right tabular-nums">{row.excused}</TableCell>
                                <TableCell className="text-right tabular-nums">{row.absent}</TableCell>
                                <TableCell className="text-right tabular-nums">{row.recorded}</TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {row.attendance_rate === null ? "—" : `${Number(row.attendance_rate).toFixed(1)}%`}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </Panel>
        </SchoolPage>
    );
}
