import { Head, Link } from "@inertiajs/react";
import { route } from "ziggy-js";
import { MailX } from "lucide-react";
import { Card, CardContent } from "@/components/ui/card";

/** Undangan tidak ditemukan, sudah dipakai, atau kedaluwarsa. */
export default function InvitationInvalid() {
    return (
        <>
            <Head title="Undangan tidak berlaku" />
            <main className="mx-auto flex min-h-[70vh] w-full max-w-xl flex-col justify-center px-4 py-10">
                <Card>
                    <CardContent className="space-y-4 text-center">
                        <div className="mx-auto flex size-11 items-center justify-center rounded-lg border border-border bg-secondary text-secondary-foreground">
                            <MailX className="size-5" />
                        </div>
                        <div className="space-y-1.5">
                            <h1 className="text-lg font-medium">Undangan tidak berlaku</h1>
                            <p className="text-sm text-muted-foreground">
                                Tautan undangan ini sudah dipakai, kedaluwarsa, atau dibatalkan. Minta administrator
                                sekolah mengirim undangan baru.
                            </p>
                        </div>
                        <Link href={route("login")} className="text-sm font-medium text-primary underline-offset-4 hover:underline">
                            Kembali ke halaman masuk
                        </Link>
                    </CardContent>
                </Card>
            </main>
        </>
    );
}
