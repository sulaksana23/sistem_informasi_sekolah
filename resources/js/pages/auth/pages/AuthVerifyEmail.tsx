import { Head, router, useForm } from "@inertiajs/react";
import { route } from "ziggy-js";
import { LogOut, MailCheck, Send } from "lucide-react";
import type { FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";

type Props = { email: string };

/**
 * Halaman pemberitahuan verifikasi email. Hanya tampil bila
 * EMAIL_VERIFICATION_REQUIRED=true (lihat config/auth.php).
 */
export default function AuthVerifyEmail({ email }: Props) {
    const form = useForm({});

    const resend = (event: FormEvent) => {
        event.preventDefault();
        form.post(route("verification.send"), { preserveScroll: true });
    };

    return (
        <>
            <Head title="Verifikasi email" />
            <main className="mx-auto flex min-h-[60vh] w-full max-w-xl flex-col justify-center px-4 py-10">
                <Card>
                    <CardContent className="space-y-4 text-center">
                        <div className="mx-auto flex size-11 items-center justify-center rounded-lg border border-border bg-secondary text-secondary-foreground">
                            <MailCheck className="size-5" />
                        </div>
                        <div className="space-y-1.5">
                            <h1 className="text-lg font-medium">Verifikasi email Anda</h1>
                            <p className="text-sm text-muted-foreground">
                                Kami mengirim tautan verifikasi ke <strong>{email}</strong>. Buka tautan tersebut
                                untuk membuka area sekolah. Bila email belum datang, periksa folder spam atau
                                kirim ulang.
                            </p>
                        </div>
                        <form onSubmit={resend} className="flex flex-wrap justify-center gap-2">
                            <Button type="submit" disabled={form.processing}>
                                <Send aria-hidden="true" />
                                {form.processing ? "Mengirim…" : "Kirim ulang tautan"}
                            </Button>
                            <Button type="button" variant="outline" onClick={() => router.post(route("logout"))}>
                                <LogOut aria-hidden="true" />
                                Keluar
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </main>
        </>
    );
}
