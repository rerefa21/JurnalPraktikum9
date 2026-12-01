import { FileText } from 'lucide-react';
import type { ChangeEvent, FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type PeminjamanFormData = {
    nama_peminjam: string;
    judul_buku: string;
    tanggal_pinjam: string;
    tanggal_kembali: string;
    status: string;
    bukti: File | null;
};

type PeminjamanFormProps = {
    data: PeminjamanFormData;
    errors: Record<string, string>;
    processing: boolean;
    isEdit: boolean;
    currentBuktiName?: string | null;
    statuses: string[];
    submitLabel: string;
    onChange: (key: keyof PeminjamanFormData, value: string | File | null) => void;
    onSubmit: (event: FormEvent) => void;
    onCancel: () => void;
};

export function PeminjamanForm({
    data,
    errors,
    processing,
    isEdit,
    currentBuktiName,
    statuses,
    submitLabel,
    onChange,
    onSubmit,
    onCancel,
}: PeminjamanFormProps) {
    const handleFileChange = (event: ChangeEvent<HTMLInputElement>) => {
        onChange('bukti', event.target.files?.[0] ?? null);
    };

    return (
        <form onSubmit={onSubmit} noValidate className="space-y-5">
            <div className="grid gap-2">
                <Label htmlFor="nama_peminjam">
                    Nama Peminjam <span className="text-red-500">*</span>
                </Label>
                <Input
                    id="nama_peminjam"
                    value={data.nama_peminjam}
                    onChange={(event) => onChange('nama_peminjam', event.target.value)}
                    placeholder="Contoh: Budi Santoso"
                    autoFocus
                />
                <InputError message={errors.nama_peminjam} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="judul_buku">
                    Judul Buku <span className="text-red-500">*</span>
                </Label>
                <Input
                    id="judul_buku"
                    value={data.judul_buku}
                    onChange={(event) => onChange('judul_buku', event.target.value)}
                    placeholder="Contoh: Pemrograman Web dengan Laravel"
                />
                <InputError message={errors.judul_buku} />
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div className="grid gap-2">
                    <Label htmlFor="tanggal_pinjam">
                        Tanggal Pinjam <span className="text-red-500">*</span>
                    </Label>
                    <Input
                        id="tanggal_pinjam"
                        type="date"
                        value={data.tanggal_pinjam}
                        onChange={(event) => onChange('tanggal_pinjam', event.target.value)}
                    />
                    <InputError message={errors.tanggal_pinjam} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="tanggal_kembali">
                        Tanggal Kembali <span className="text-red-500">*</span>
                    </Label>
                    <Input
                        id="tanggal_kembali"
                        type="date"
                        value={data.tanggal_kembali}
                        onChange={(event) => onChange('tanggal_kembali', event.target.value)}
                    />
                    <InputError message={errors.tanggal_kembali} />
                </div>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="status">
                    Status <span className="text-red-500">*</span>
                </Label>
                <select
                    id="status"
                    value={data.status}
                    onChange={(event) => onChange('status', event.target.value)}
                    className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                >
                    {statuses.map((status) => (
                        <option key={status} value={status}>
                            {status}
                        </option>
                    ))}
                </select>
                <InputError message={errors.status} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="bukti">
                    Bukti Peminjaman {!isEdit && <span className="text-red-500">*</span>}
                </Label>
                {isEdit && currentBuktiName && (
                    <div className="flex items-center gap-2 rounded-md border bg-muted/40 px-3 py-2 text-xs">
                        <FileText className="size-4 text-muted-foreground" />
                        <span className="text-muted-foreground">Bukti saat ini:</span>
                        <span className="font-medium">{currentBuktiName}</span>
                    </div>
                )}
                <input
                    key={data.bukti ? data.bukti.name : 'empty'}
                    id="bukti"
                    type="file"
                    accept=".jpg,.jpeg,.png,.pdf"
                    onChange={handleFileChange}
                    className="block w-full text-sm file:mr-4 file:rounded-md file:border-0 file:bg-primary file:px-4 file:py-2 file:text-sm file:font-semibold file:text-primary-foreground hover:file:bg-primary/90"
                />
                <p className="text-xs text-muted-foreground">
                    Format JPG, JPEG, PNG, atau PDF (maks. 2 MB).
                    {isEdit && ' Kosongkan jika tidak ingin mengganti bukti.'}
                </p>
                <InputError message={errors.bukti} />
            </div>

            <div className="flex justify-end gap-2 pt-2">
                <Button type="button" variant="secondary" onClick={onCancel} disabled={processing}>
                    Batal
                </Button>
                <Button type="submit" disabled={processing}>
                    {processing ? 'Menyimpan...' : submitLabel}
                </Button>
            </div>
        </form>
    );
}
