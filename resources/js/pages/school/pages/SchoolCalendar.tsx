import { router, useForm } from "@inertiajs/react";
import { route } from "ziggy-js";
import { CalendarDays, Pencil, Plus, Trash2 } from "lucide-react";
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

type EventRow = {
    id: number; academic_year_id: number | null; year_name: string | null; title: string;
    type: string; type_label: string; starts_on: string; ends_on: string | null; description: string | null;
};
type Props = {
    years: SelectOption[]; selected_year: number | null; events: EventRow[]; types: SelectOption[];
};
type FormData = {
    academic_year_id: string; title: string; type: string;
    starts_on: string; ends_on: string; description: string;
};

export default function SchoolCalendar({ years, selected_year, events, types }: Props) {
    const [editing, setEditing] = useState<EventRow | null>(null);
    const [deleting, setDeleting] = useState<EventRow | null>(null);
    const fields: FieldSpec[] = useMemo(() => [
        { name: "title", label: "Judul agenda", type: "text", required: true },
        { name: "type", label: "Jenis", type: "select", required: true, options: types },
        { name: "academic_year_id", label: "Tahun ajaran (opsional)", type: "select", options: years },
        { name: "starts_on", label: "Tanggal mulai", type: "date", required: true },
        { name: "ends_on", label: "Tanggal selesai (opsional)", type: "date" },
        { name: "description", label: "Keterangan", type: "textarea" },
    ], [types, years]);

    const blank = (row?: EventRow): FormData => ({
        academic_year_id: String(row?.academic_year_id ?? selected_year ?? ""),
        title: row?.title ?? "",
        type: row?.type ?? "activity",
        starts_on: row?.starts_on ?? "",
        ends_on: row?.ends_on ?? "",
        description: row?.description ?? "",
    });

    const form = useForm<FormData>(blank());
    const reset = () => { setEditing(null); form.setData(blank()); form.clearErrors(); };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (editing) form.put(route("school.academic-calendar.update", { id: editing.id }), { onSuccess: reset });
        else form.post(route("school.academic-calendar.store"), { onSuccess: reset });
    };

    const edit = (row: EventRow) => { setEditing(row); form.setData(blank(row)); form.clearErrors(); };
    const confirmDelete = () => {
        if (!deleting) return;
        form.delete(route("school.academic-calendar.destroy", { id: deleting.id }), {
            preserveScroll: true,
            onFinish: () => setDeleting(null),
        });
    };
    const filterYear = (value: string) => router.get(route("school.academic-calendar.index"), {
        academic_year_id: value || undefined,
    }, { preserveScroll: true, replace: true });

    return (
        <SchoolPage
            title="Kalender Akademik"
            description="Hari libur, ujian, kegiatan, dan rapat sekolah per tahun ajaran."
        >
            <Panel
                title={editing ? "Ubah agenda" : "Tambah agenda"}
                description={editing ? "Perbarui agenda lalu simpan." : "Catat libur, ujian, atau kegiatan penting sekolah."}
            >
                <form onSubmit={submit} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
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
                            {form.processing ? "Menyimpan…" : editing ? "Simpan perubahan" : "Tambah agenda"}
                        </Button>
                        {editing && <Button type="button" variant="outline" onClick={reset}>Batal</Button>}
                    </div>
                </form>
            </Panel>

            <Panel
                title="Daftar agenda"
                description={`${events.length} agenda${selected_year ? ` pada tahun ajaran terpilih` : ""}.`}
                actions={
                    <div className="w-52">
                        <SchoolField
                            field={{ name: "academic_year_id", label: "Tahun ajaran", type: "select", options: years }}
                            value={String(selected_year ?? "")}
                            onChange={(value) => filterYear(String(value))}
                        />
                    </div>
                }
            >
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Tanggal</TableHead>
                            <TableHead>Agenda</TableHead>
                            <TableHead>Jenis</TableHead>
                            <TableHead>Tahun ajaran</TableHead>
                            <TableHead>Keterangan</TableHead>
                            <TableHead className="text-right">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {events.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={6} className="py-10 text-center text-muted-foreground">
                                    <CalendarDays className="mx-auto mb-2 size-5" aria-hidden="true" />
                                    Belum ada agenda pada filter ini.
                                </TableCell>
                            </TableRow>
                        ) : events.map((row) => (
                            <TableRow key={row.id}>
                                <TableCell className="whitespace-nowrap tabular-nums">
                                    {row.starts_on}{row.ends_on && row.ends_on !== row.starts_on ? ` – ${row.ends_on}` : ""}
                                </TableCell>
                                <TableCell className="font-medium">{row.title}</TableCell>
                                <TableCell>{row.type_label}</TableCell>
                                <TableCell>{row.year_name ?? "—"}</TableCell>
                                <TableCell className="max-w-xs truncate">{row.description ?? "—"}</TableCell>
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
            </Panel>

            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title="Hapus agenda ini?"
                description={deleting ? `Agenda "${deleting.title}" akan dihapus dari kalender.` : undefined}
                busy={form.processing}
                onConfirm={confirmDelete}
            />
        </SchoolPage>
    );
}
