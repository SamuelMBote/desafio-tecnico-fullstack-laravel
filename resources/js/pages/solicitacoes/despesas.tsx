import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import IndicadorEtapasSolicitacao from '@/components/indicador-etapas-solicitacao';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';
import { despesas, identificacao } from '@/routes/solicitacoes';
import type { BreadcrumbItem } from '@/types';

export default function Despesas({ protocolo }: { protocolo: string }) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Minhas solicitações', href: dashboard() },
        { title: 'Despesas', href: despesas(protocolo) },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Despesas da solicitação" />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <header className="space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                        Nova solicitação de reembolso
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Protocolo {protocolo}
                    </p>
                </header>
                <IndicadorEtapasSolicitacao etapaAtual={2} />
                <Card>
                    <CardHeader>
                        <CardTitle>
                            <h2 className="text-lg">Despesas</h2>
                        </CardTitle>
                        <CardDescription>
                            A identificação está salva. O cadastro das despesas
                            será disponibilizado na próxima etapa de
                            desenvolvimento.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap justify-between gap-3">
                        <Button variant="outline" asChild>
                            <Link href={identificacao(protocolo)}>
                                <ArrowLeft />
                                Voltar
                            </Link>
                        </Button>
                        <Button asChild>
                            <Link href={dashboard()}>
                                <Save />
                                Sair do rascunho
                            </Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
