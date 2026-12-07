import { router } from "@inertiajs/react";
import { route } from "ziggy-js";
import { ArrowLeft, RotateCcw, Search } from "lucide-react";
import { useState, type FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import {
    PaginationMeta,
    Panel,
    SchoolPage,
    ServerPagination,
    TableColumn,
} from "@/components/common/SchoolShared";
type FormValue = string | number | boolean | null;
type ArchiveRow = Record<string, FormValue> & { id: number; deleted_at: string | null };
type Props = {
    section: string; title: string; description: string; columns: TableColumn[];
    records: ArchiveRow[]; search: string; pagination: PaginationMeta;
};
export default function SchoolCatalogArchive(props: Props) {
    const [search, setSearch] = useState(props.search);
    const [navigating, setNavigating] = useState(false);
    const [busyId, setBusyId] = useState<number | null>(null);
    const visit = (params: { search?: string; page?: number }) => {
        const query = { search: params.search || undefined, page: params.page && params.page > 1 ? params.page : undefined };
        router.get(window.location.pathname, query, {
            preserveState: true, preserveScroll: true, replace: true,
            only: ["records", "pagination", "search"],
            onStart: () => setNavigating(true), onFinish: () => setNavigating(false),
        });
    };
    const submitSearch = (event: FormEvent) => { event.preventDefault(); visit({ search }); };
    const restore = (row: ArchiveRow) => {
        router.post(route("school.catalog.restore", { section: props.section, id: row.id }), {}, {
            preserveScroll: true,
            onStart: () => setBusyId(row.id),
            onFinish: () => setBusyId(null),
        });
    };
    const rowLabel = (row: ArchiveRow) => String(
        row.name ?? row.student_number ?? row.employee_number ?? row.id,
    );
    return <SchoolPage
        title={`Arsip ${props.title}`}
        description="Data yang dihapus tetap tersimpan untuk retensi dan dapat dipulihkan selama nomornya belum dipakai data aktif."
        actions={
            <Button type="button" variant="outline"
                onClick={() => router.get(route(`school.${props.section}.index`))}>
                <ArrowLeft aria-hidden="true" />
                Kembali ke daftar
            </Button>
        }
    >
        <Panel title="Daftar arsip" description={`${props.pagination.total} data dihapus.`}
            actions={
                <form role="search" onSubmit={submitSearch} className="flex gap-2">
                    <Input aria-label="Cari arsip" placeholder="Cari…" value={search} maxLength={100}
                        onChange={(event) => setSearch(event.currentTarget.value)} className="w-48" />
                    <Button type="submit" variant="outline" size="sm" disabled={navigating}>
                        <Search aria-hidden="true" />
                        Cari
                    </Button>
                </form>
            }>
            <Table>
                <TableHeader>
                    <TableRow>
                        {props.columns.map((column) => <TableHead key={column.key}>{column.label}</TableHead>)}
                        <TableHead>Dihapus</TableHead>
                        <TableHead className="text-right">Aksi</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {props.records.length === 0 ? (
                        <TableRow>
                            <TableCell colSpan={props.columns.length + 2} className="py-10 text-center text-muted-foreground">
                                {props.search ? "Tidak ada arsip yang cocok dengan pencarian." : "Arsip kosong."}
                            </TableCell>
                        </TableRow>
                    ) : props.records.map((row) => (
                        <TableRow key={row.id}>
                            {props.columns.map((column) => <TableCell key={column.key}>{String(row[column.key] ?? "—")}</TableCell>)}
                            <TableCell>{row.deleted_at ?? "—"}</TableCell>
                            <TableCell className="text-right">
                                <Button type="button" variant="outline" size="sm" disabled={busyId === row.id}
                                    onClick={() => restore(row)}
                                    aria-label={`Pulihkan ${rowLabel(row)}`}>
                                    <RotateCcw aria-hidden="true" />
                                    {busyId === row.id ? "Memulihkan…" : "Pulihkan"}
                                </Button>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            <ServerPagination meta={props.pagination} busy={navigating}
                onPageChange={(page) => visit({ search: props.search, page })} />
        </Panel>
    </SchoolPage>;
}
