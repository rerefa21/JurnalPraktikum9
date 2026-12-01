import { Head, Link } from '@inertiajs/react';
import { BookOpen, ClipboardList, Clock, ShieldCheck, Users } from 'lucide-react';
import { useSharedProps } from '@/hooks/use-shared-props';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type DashboardProps = {
    totalBuku: number;
    totalStok: number;
    totalPeminjaman: number;
    totalDipinjam: number;
    totalUsers: number | null;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

export default function Dashboard({
    totalBuku,
    totalStok,
    totalPeminjaman,
    totalDipinjam,
    totalUsers,
}: DashboardProps) {
    const { user, isAdmin } = useSharedProps();

    const cards = [
        {
            title: 'Judul Buku',
            description: `${totalStok} eksemplar tersedia`,
            value: totalBuku,
            icon: BookOpen,
            href: '/buku',
        },
        {
            title: 'Peminjaman',
            description: 'Seluruh transaksi peminjaman',
            value: totalPeminjaman,
            icon: ClipboardList,
            href: '/peminjaman',
        },
        {
            title: 'Masih Dipinjam',
            description: 'Belum dikembalikan',
            value: totalDipinjam,
            icon: Clock,
            href: '/peminjaman',
        },
        ...(isAdmin && totalUsers !== null
            ? [
                  {
                      title: 'Pengguna',
                      description: 'Admin dan anggota',
                      value: totalUsers,
                      icon: Users,
                      href: '/admin/users',
                  },
              ]
            : []),
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="rounded-xl border border-sidebar-border/70 p-6 dark:border-sidebar-border">
                    <h1 className="text-xl font-semibold">Selamat datang, {user.name}!</h1>
                    <p className="mt-1 flex items-center gap-2 text-sm text-muted-foreground">
                        <ShieldCheck className="size-4" />
                        Anda login sebagai {isAdmin ? 'Admin' : 'User'} di aplikasi SiPustaka.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {cards.map((card) => (
                        <Link
                            key={card.title}
                            href={card.href}
                            className="rounded-xl border border-sidebar-border/70 p-6 transition hover:bg-accent dark:border-sidebar-border"
                        >
                            <card.icon className="size-6 text-muted-foreground" />
                            <p className="mt-4 text-3xl font-bold">{card.value}</p>
                            <p className="text-sm font-medium">{card.title}</p>
                            <p className="text-xs text-muted-foreground">{card.description}</p>
                        </Link>
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
