import { Head } from '@inertiajs/react';
import { FileText, Pencil, Plus, RefreshCw, Search, Trash2 } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { AlertMessage } from '@/components/alert-message';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { apiFetch } from '@/lib/api';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';
import { PeminjamanForm } from '../components/peminjaman-form';
import type { PeminjamanFormData } from '../components/peminjaman-form';

type PeminjamanRow = {
    id: number;
    nama_peminjam: string;
    judul_buku: string;
    tanggal_pinjam: string;
    tanggal_kembali: string;
    status: string;
    bukti_nama: string | null;
    bukti_url: string | null;
    created_at: string | null;
};

type Meta = {
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

type ListResponse = {
    data: PeminjamanRow[];
    meta: Meta;
};

type Flash = { success?: string; error?: string };

type IndexProps = {
    statuses: string[];
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Peminjaman', href: '/peminjaman' }];

const emptyForm = (): PeminjamanFormData => ({
    nama_peminjam: '',
    judul_buku: '',
    tanggal_pinjam: new Date().toISOString().slice(0, 10),
    tanggal_kembali: new Date().toISOString().slice(0, 10),
    status: 'Dipinjam',
    bukti: null,
});

export default function Index({ statuses }: IndexProps) {
    const [rows, setRows] = useState<PeminjamanRow[]>([]);
    const [meta, setMeta] = useState<Meta>({
        current_page: 1,
        last_page: 1,
        per_page: 10,
        from: null,
        to: null,
        total: 0,
    });
    const [search, setSearch] = useState('');
    const [appliedSearch, setAppliedSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('');
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(false);
    const [flash, setFlash] = useState<Flash>({});

    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<PeminjamanRow | null>(null);
    const [form, setForm] = useState<PeminjamanFormData>(emptyForm);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [submitting, setSubmitting] = useState(false);

    const [deleting, setDeleting] = useState<PeminjamanRow | null>(null);
    const [deletingProcessing, setDeletingProcessing] = useState(false);

    const load = useCallback(async () => {
        setLoading(true);

        try {
            const params = new URLSearchParams({ page: String(page) });

            if (appliedSearch !== '') {
                params.set('search', appliedSearch);
            }

            if (statusFilter !== '') {
                params.set('status', statusFilter);
            }

            const response = await apiFetch<ListResponse>(`/peminjaman/data?${params.toString()}`);
            setRows(response.data);
            setMeta(response.meta);
        } catch (error) {
            setFlash({ error: (error as Error).message });
        } finally {
            setLoading(false);
        }
    }, [page, appliedSearch, statusFilter]);

    useEffect(() => {
        load();
    }, [load]);

    const changeForm = (key: keyof PeminjamanFormData, value: string | File | null) => {
        setForm((previous) => ({ ...previous, [key]: value }) as PeminjamanFormData);
        setErrors((previous) => {
            const next = { ...previous };
            delete next[key];
            return next;
        });
    };

    const openCreate = () => {
        setEditing(null);
        setForm(emptyForm());
        setErrors({});
        setDialogOpen(true);
    };

    const openEdit = (row: PeminjamanRow) => {
        setEditing(row);
        setForm({
            nama_peminjam: row.nama_peminjam,
            judul_buku: row.judul_buku,
            tanggal_pinjam: row.tanggal_pinjam,
            tanggal_kembali: row.tanggal_kembali,
            status: row.status,
            bukti: null,
        });
        setErrors({});
        setDialogOpen(true);
    };

    const handleSearch = (event: FormEvent) => {
        event.preventDefault();
        setPage(1);
        setAppliedSearch(search.trim());
    };

    const handleSubmit = async (event: FormEvent) => {
        event.preventDefault();
        setSubmitting(true);
        setErrors({});

        const body = new FormData();
        body.append('nama_peminjam', form.nama_peminjam);
        body.append('judul_buku', form.judul_buku);
        body.append('tanggal_pinjam', form.tanggal_pinjam);
        body.append('tanggal_kembali', form.tanggal_kembali);
        body.append('status', form.status);

        if (form.bukti) {
            body.append('bukti', form.bukti);
        }

        try {
            if (editing) {
                body.append('_method', 'PUT');
                await apiFetch(`/peminjaman/${editing.id}`, { method: 'POST', body });
            } else {
                await apiFetch('/peminjaman', { method: 'POST', body });
            }

            setDialogOpen(false);
            setFlash({
                success: editing
                    ? 'Data peminjaman berhasil diperbarui.'
                    : 'Data peminjaman berhasil ditambahkan.',
            });
            await load();
        } catch (error) {
            const apiError = error as Error & { status?: number; errors?: Record<string, string[]> };

            if (apiError.status === 422 && apiError.errors) {
                setErrors(Object.fromEntries(Object.entries(apiError.errors).map(([key, value]) => [key, value[0]])));
            } else {
                setFlash({ error: apiError.message });
            }
        } finally {
            setSubmitting(false);
        }
    };

    const handleDelete = async () => {
        if (!deleting) {
            return;
        }

        setDeletingProcessing(true);

        try {
            await apiFetch(`/peminjaman/${deleting.id}`, { method: 'DELETE' });
            setFlash({ success: 'Data peminjaman berhasil dihapus.' });
            setDeleting(null);

            // Jika data terakhir pada halaman ini dihapus, mundur satu halaman.
            if (rows.length === 1 && meta.current_page > 1) {
                setPage(meta.current_page - 1);
            } else {
                await load();
            }
        } catch (error) {
            setFlash({ error: (error as Error).message });
        } finally {
            setDeletingProcessing(false);
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Peminjaman" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 className="text-xl font-semibold">Peminjaman Buku</h1>
                        <p className="text-sm text-muted-foreground">
                            Total {meta.total} peminjaman. Data dimuat tanpa berpindah halaman (AJAX).
                        </p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus /> Catat Peminjaman
                    </Button>
                </div>

                <AlertMessage type="success" message={flash.success} onClose={() => setFlash({})} />
                <AlertMessage type="error" message={flash.error} onClose={() => setFlash({})} />

                <div className="flex flex-wrap gap-2">
                    <form onSubmit={handleSearch} className="flex flex-1 gap-2">
                        <Input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Cari nama peminjam atau judul buku..."
                            className="max-w-sm"
                        />
                        <Button type="submit" variant="secondary">
                            <Search /> Cari
                        </Button>
                    </form>
                    <select
                        value={statusFilter}
                        onChange={(event) => {
                            setPage(1);
                            setStatusFilter(event.target.value);
                        }}
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                    >
                        <option value="">Semua status</option>
                        {statuses.map((status) => (
                            <option key={status} value={status}>
                                {status}
                            </option>
                        ))}
                    </select>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => load()}
                        disabled={loading}
                        title="Muat ulang data"
                    >
                        <RefreshCw className={loading ? 'animate-spin' : ''} /> Muat Ulang
                    </Button>
                </div>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">No</th>
                                <th className="px-4 py-3 font-medium">Nama Peminjam</th>
                                <th className="px-4 py-3 font-medium">Judul Buku</th>
                                <th className="px-4 py-3 font-medium">Tanggal Pinjam</th>
                                <th className="px-4 py-3 font-medium">Tanggal Kembali</th>
                                <th className="px-4 py-3 font-medium">Status</th>
                                <th className="px-4 py-3 font-medium">Bukti</th>
                                <th className="px-4 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {loading && rows.length === 0 && (
                                <tr>
                                    <td colSpan={8} className="px-4 py-8 text-center text-muted-foreground">
                                        Memuat data...
                                    </td>
                                </tr>
                            )}
                            {!loading && rows.length === 0 && (
                                <tr>
                                    <td colSpan={8} className="px-4 py-8 text-center text-muted-foreground">
                                        Data peminjaman tidak ditemukan.
                                    </td>
                                </tr>
                            )}
                            {rows.map((row, index) => (
                                <tr key={row.id} className="border-t">
                                    <td className="px-4 py-3">{(meta.from ?? 1) + index}</td>
                                    <td className="px-4 py-3 font-medium">{row.nama_peminjam}</td>
                                    <td className="px-4 py-3">{row.judul_buku}</td>
                                    <td className="px-4 py-3">{row.tanggal_pinjam}</td>
                                    <td className="px-4 py-3">{row.tanggal_kembali}</td>
                                    <td className="px-4 py-3">
                                        <Badge variant={row.status === 'Dipinjam' ? 'default' : 'secondary'}>
                                            {row.status}
                                        </Badge>
                                    </td>
                                    <td className="px-4 py-3">
                                        {row.bukti_url ? (
                                            <a
                                                href={row.bukti_url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="inline-flex max-w-[160px] items-center gap-1 text-xs text-primary hover:underline"
                                            >
                                                <FileText className="size-3.5 shrink-0" />
                                                <span className="truncate">{row.bukti_nama ?? 'Lihat bukti'}</span>
                                            </a>
                                        ) : (
                                            <span className="text-xs text-muted-foreground">-</span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex justify-end gap-2">
                                            <Button size="sm" variant="outline" onClick={() => openEdit(row)}>
                                                <Pencil className="size-4" /> Edit
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="destructive"
                                                onClick={() => setDeleting(row)}
                                            >
                                                <Trash2 className="size-4" /> Hapus
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <p className="text-muted-foreground">
                        Menampilkan {meta.from ?? 0}-{meta.to ?? 0} dari {meta.total} data
                    </p>
                    <div className="flex flex-wrap items-center gap-1">
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={meta.current_page <= 1 || loading}
                            onClick={() => setPage(meta.current_page - 1)}
                        >
                            Sebelumnya
                        </Button>
                        <span className="px-2 text-muted-foreground">
                            Halaman {meta.current_page} dari {meta.last_page}
                        </span>
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={meta.current_page >= meta.last_page || loading}
                            onClick={() => setPage(meta.current_page + 1)}
                        >
                            Berikutnya
                        </Button>
                    </div>
                </div>
            </div>

            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>{editing ? 'Edit Peminjaman' : 'Catat Peminjaman'}</DialogTitle>
                        <DialogDescription>
                            {editing
                                ? 'Perbarui data peminjaman tanpa meninggalkan halaman ini.'
                                : 'Isi data peminjaman baru beserta bukti pendukungnya.'}
                        </DialogDescription>
                    </DialogHeader>

                    <PeminjamanForm
                        data={form}
                        errors={errors}
                        processing={submitting}
                        isEdit={editing !== null}
                        currentBuktiName={editing?.bukti_nama}
                        statuses={statuses}
                        submitLabel={editing ? 'Simpan Perubahan' : 'Simpan'}
                        onChange={changeForm}
                        onSubmit={handleSubmit}
                        onCancel={() => setDialogOpen(false)}
                    />
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={deleting !== null}
                description={`Yakin ingin menghapus peminjaman "${deleting?.judul_buku}" oleh ${deleting?.nama_peminjam}? Bukti peminjaman juga akan dihapus.`}
                processing={deletingProcessing}
                onConfirm={handleDelete}
                onOpenChange={(open) => !open && setDeleting(null)}
            />
        </AppLayout>
    );
}
