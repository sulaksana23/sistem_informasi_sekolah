import { useForm } from "@inertiajs/react";
import { route } from "ziggy-js";
import { Download, Upload } from "lucide-react";
import { useState, type FormEvent } from "react";
import { Button, buttonVariants } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Panel } from "@/components/common/SchoolShared";
import { cn } from "@/lib/utils";

/**
 * Impor/ekspor data siswa berbasis CSV. Impor bersifat all-or-nothing:
 * bila ada baris tidak valid, tidak ada data yang disimpan dan pesan
 * kesalahan menyebut nomor barisnya.
 */
export default function StudentImportPanel() {
    const form = useForm<{ file: File | null }>({ file: null });
    const [inputKey, setInputKey] = useState(0);
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route("school.students.import"), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset("file");
                setInputKey((key) => key + 1);
            },
        });
    };
    return <Panel
        title="Impor / ekspor data siswa"
        description="Tambah siswa secara massal dari CSV, atau unduh seluruh data siswa (tanpa arsip) sebagai CSV."
    >
        <form onSubmit={submit} className="grid gap-4 lg:grid-cols-[1fr_auto] lg:items-end">
            <div className="grid gap-1.5">
                <Label htmlFor="student-csv">Berkas CSV</Label>
                <Input
                    key={inputKey}
                    id="student-csv"
                    type="file"
                    accept=".csv,text/csv"
                    aria-invalid={Boolean(form.errors.file)}
                    onChange={(event) => form.setData("file", event.currentTarget.files?.[0] ?? null)}
                />
                {form.errors.file && <p className="text-xs text-destructive">{form.errors.file}</p>}
                <p className="text-xs text-muted-foreground">
                    Kolom: student_number, nisn, name, gender, birth_date, phone, address, status.
                    Gender menerima male/female atau L/P; status menerima active/graduated/transferred/inactive
                    atau aktif/lulus/pindah/tidak aktif. Maksimal 1.000 baris dan 2 MB.
                </p>
            </div>
            <div className="flex flex-wrap gap-2">
                <Button type="submit" disabled={form.processing || !form.data.file}>
                    <Upload aria-hidden="true" />
                    {form.processing ? "Mengimpor…" : "Impor CSV"}
                </Button>
                <a className={cn(buttonVariants({ variant: "outline" }))} href={route("school.students.import-template")}>
                    <Download aria-hidden="true" />
                    Template
                </a>
                <a className={cn(buttonVariants({ variant: "outline" }))} href={route("school.students.export")}>
                    <Download aria-hidden="true" />
                    Ekspor data
                </a>
            </div>
        </form>
    </Panel>;
}
