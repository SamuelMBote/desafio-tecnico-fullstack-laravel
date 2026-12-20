import { Head, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Painel',
        href: dashboard(),
    },
];

export default function Dashboard() {
    const { auth } = usePage().props;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Painel" />
            <div className="flex flex-1 flex-col gap-2 p-6">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Olá, {auth.user.name}
                </h1>
                <p className="text-muted-foreground">
                    Sua conta está pronta para usar.
                </p>
            </div>
        </AppLayout>
    );
}
