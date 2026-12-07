import { router, useForm } from "@inertiajs/react";
import { route } from "ziggy-js";
import { CalendarClock, Pencil, Plus, Trash2 } from "lucide-react";
import { useMemo, useState, type FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import {
    ConfirmDialog,
    Panel,
    SchoolField,
    SchoolPage,
    type FieldSpec,
    type SelectOption,
} from "@/components/common/SchoolShared";

type ScheduleRow = {
    id: number; academic_year_id: number; year_name: string | null;
    school_class_id: number; class_name: string | null;
    subject_id: number; subject_name: string | null;
    teacher_id: number | null; teacher_name: string | null;
    day_of_week: number; day_label: string; starts_at: string; ends_at: string; room: string | null;
};
type Props = {
    years: SelectOption[]; classes: SelectOption[]; subjects: SelectOption[]; teachers: SelectOption[];
    days: SelectOption[]; selected_year: number | null; selected_class: number | null; schedules: ScheduleRow[];
};
type FormData = {
    academic_year_id: string; school_class_id: string; subject_id: string; teacher_id: string;
    day_of_week: string; starts_at: string; ends_at: string; room: string;
};

export default function SchoolSchedules({
    years, classes, subjects, teachers, days, selected_year, selected_class, schedules,
}: Props) {
    const [editing, setEditing] = useState<ScheduleRow | null>(null);
    const [deleting, setDeleting] = useState<ScheduleRow | null>(null);

    const fields: FieldSpec[] = useMemo(() => [
        { name: "academic_year_id", label: "Tahun ajaran", type: "select", required: true, options: years },
        { name: "school_class_id", label: "Kelas", type: "select", required: true, options: classes },
        { name: "subject_id", label: "Mata pelajaran", type: "select", required: true, options: subjects },
        { name: "teacher_id", label: "Guru (opsional)", type: "select", options: teachers },
        { name: "day_of_week", label: "Hari", type: "select", required: true, options: days },
        { name: "starts_at", label: "Jam mulai (HH:MM)", type: "text", required: true },
        { name: "ends_at", label: "Jam selesai (HH:MM)", type: "text", required: true },
        { name: "room", label: "Ruang (opsional)", type: "text" },
    ], [classes, days, subjects, teachers, years]);

    const blank = (row?: ScheduleRow): FormData => ({
        academic_year_id: String(row?.academic_year_id ?? selected_year ?? ""),
        school_class_id: String(row?.school_class_id ?? selected_class ?? ""),
        subject_id: String(row?.subject_id ?? ""),
        teacher_id: String(row?.teacher_id ?? ""),
        day_of_week: String(row?.day_of_week ?? 1),
        starts_at: row?.starts_at ?? "",
        ends_at: row?.ends_at ?? "",
        room: row?.room ?? "",
    });

    const form = useForm<FormData>(blank());
    const reset = () => { setEditing(null); form.setData(blank()); form.clearErrors(); };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (editing) form.put(route("school.schedules.update", { id: editing.id }), { onSuccess: reset });
        else form.post(route("school.schedules.store"), { onSuccess: reset });
    };

    const edit = (row: ScheduleRow) => { setEditing(row); form.setData(blank(row)); form.clearErrors(); };
    const confirmDelete = () => {
        if (!deleting) return;
        form.delete(route("school.schedules.destroy", { id: deleting.id }), {
            preserveScroll: true,
            onFinish: () => setDeleting(null),
        });
    };
    const applyFilter = (params: { year?: string; schoolClass?: string }) => router.get(route("school.schedules.index"), {
        academic_year_id: params.year || undefined,
        school_class_id: params.schoolClass || undefined,
    }, { preserveScroll: true, replace: true });

    const grouped = useMemo(() => {
        const map = new Map<string, ScheduleRow[]>();
        for (const row of schedules) {
            const list = map.get(row.day_label) ?? [];
            list.push(row);
            map.set(row.day_label, list);
        }
        return [...map.entries()];
    }, [schedules]);

    return (
        <SchoolPage
            title="Jadwal Pelajaran"
            description="Susun jadwal per kelas dan tahun ajaran. Bentrokan jam kelas atau guru ditolak otomatis."
        >
            <Panel
                title={editing ? "Ubah jadwal" : "Tambah jadwal"}
                description={editing ? "Perbarui jadwal lalu simpan." : "Pilih kelas, mapel, guru, hari, dan jam pelajaran."}
            >
                <form onSubmit={submit} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        {fields.map((field) => (
                            <SchoolField
                                key={field.name}
                                field={field}
                                value={form.data[field.name as keyof FormData]}
                                onChange={(value) => form.setData(field.name as keyof FormData, String(value))}
                                error={form.errors[field.name as keyof FormData]}
                            />
                        ))}
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button type="submit" disabled={form.processing}>
                            {editing ? <Pencil /> : <Plus />}
                            {form.processing ? "Menyimpan…" : editing ? "Simpan perubahan" : "Tambah jadwal"}
                        </Button>
                        {editing && <Button type="button" variant="outline" onClick={reset}>Batal</Button>}
                    </div>
                </form>
            </Panel>

            <Panel
                title="Jadwal tersimpan"
                description={`${schedules.length} jam pelajaran pada filter ini.`}
                actions={
                    <div className="flex flex-wrap items-end gap-2">
                        <div className="w-44">
                            <SchoolField
                                field={{ name: "academic_year_id", label: "Tahun ajaran", type: "select", options: years }}
                                value={String(selected_year ?? "")}
                                onChange={(value) => applyFilter({ year: String(value), schoolClass: String(selected_class ?? "") })}
                            />
                        </div>
                        <div className="w-44">
                            <SchoolField
                                field={{ name: "school_class_id", label: "Kelas", type: "select", options: classes }}
                                value={String(selected_class ?? "")}
                                onChange={(value) => applyFilter({ year: String(selected_year ?? ""), schoolClass: String(value) })}
                            />
                        </div>
                    </div>
                }
            >
                {grouped.length === 0 ? (
                    <p className="py-10 text-center text-sm text-muted-foreground">
                        <CalendarClock className="mx-auto mb-2 size-5" aria-hidden="true" />
                        Belum ada jadwal pada filter ini.
                    </p>
                ) : grouped.map(([day, rows]) => (
                    <div key={day} className="mb-6 last:mb-0">
                        <h3 className="mb-2 text-sm font-semibold text-secondary-foreground">{day}</h3>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Jam</TableHead>
                                    <TableHead>Kelas</TableHead>
                                    <TableHead>Mata pelajaran</TableHead>
                                    <TableHead>Guru</TableHead>
                                    <TableHead>Ruang</TableHead>
                                    <TableHead className="text-right">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {rows.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell className="whitespace-nowrap tabular-nums">{row.starts_at}–{row.ends_at}</TableCell>
                                        <TableCell>{row.class_name ?? "—"}</TableCell>
                                        <TableCell className="font-medium">{row.subject_name ?? "—"}</TableCell>
                                        <TableCell>{row.teacher_name ?? "—"}</TableCell>
                                        <TableCell>{row.room ?? "—"}</TableCell>
                                        <TableCell className="text-right">
                                            <div className="flex justify-end gap-1">
                                                <Button type="button" variant="ghost" size="sm" onClick={() => edit(row)}>
                                                    <Pencil /> Ubah
                                                </Button>
                                                <Button type="button" variant="ghost" size="sm" className="text-destructive"
                                                    onClick={() => setDeleting(row)}>
                                                    <Trash2 /> Hapus
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                ))}
            </Panel>

            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title="Hapus jadwal ini?"
                description={deleting
                    ? `${deleting.subject_name ?? "Jadwal"} ${deleting.class_name ?? ""} (${deleting.day_label} ${deleting.starts_at}–${deleting.ends_at}) akan dihapus.`
                    : undefined}
                busy={form.processing}
                onConfirm={confirmDelete}
            />
        </SchoolPage>
    );
}
