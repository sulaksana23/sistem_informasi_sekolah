import { Head, Link, router } from "@inertiajs/react";
import { route } from "ziggy-js";
import { ArrowRight, Building2, LogIn, UserPlus } from "lucide-react";
import { useState } from "react";
import { Alert, AlertDescription } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";

type Props = {
    token: string;
    school_name: string | null;
    email: string;
    role_label: string;
    expires_at: string | null;
    authenticated: boolean;
    email_matches: boolean;
};

/**
 * Halaman penerimaan undangan. Tamu diarahkan masuk/mendaftar dengan email
 * undangan; pengguna yang sudah masuk cukup menekan "Terima undangan".
 */
export default function InvitationAccept({
    token,
    school_name,
    email,
    role_label,
    expires_at,
    authenticated,
    email_matches,
}: Props) {
    const [busy, setBusy] = useState(false);

    const accept = () => {
        router.post(route("invitations.accept", { token }), {}, {
            onStart: () => setBusy(true),
            onFinish: () => setBusy(false),
        });
    };

    return (
        <>
            <Head title="Undangan bergabung" />
            <main className="mx-auto flex min-h-[70vh] w-full max-w-xl flex-col justify-center px-4 py-10">
                <Card>
                    <CardContent className="space-y-5">
                        <div className="flex size-11 items-center justify-center rounded-lg border border-brand-soft bg-brand-softer text-primary">
                            <Building2 className="size-5" />
                        </div>
                        <div className="space-y-1.5">
                            <h1 className="text-xl font-semibold">Undangan bergabung</h1>
                            <p className="text-sm text-muted-foreground">
                                Anda diundang bergabung di <strong>{school_name ?? "sekolah"}</strong> dengan peran{" "}
                                <strong>{role_label}</strong>.
                                {expires_at && <> Tautan berlaku sampai {expires_at}.</>}
                            </p>
                        </div>

                        <div className="rounded-md border border-border bg-muted/40 p-3 text-sm">
                            Email undangan: <strong>{email}</strong>
                        </div>

                        {!authenticated && (
                            <>
                                <p className="text-sm text-muted-foreground">
                                    Masuk bila sudah punya akun, atau daftar baru memakai email di atas.
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    <Link
                                        className="inline-flex h-9 items-center gap-1.5 rounded-sm bg-primary px-3 text-sm font-semibold text-primary-foreground"
                                        href={route("login", { invitation: token })}
                                    >
                                        <LogIn aria-hidden="true" className="size-4" />
                                        Masuk
                                    </Link>
                                    <Link
                                        className="inline-flex h-9 items-center gap-1.5 rounded-sm border border-border px-3 text-sm font-semibold"
                                        href={route("register", { invitation: token })}
                                    >
                                        <UserPlus aria-hidden="true" className="size-4" />
                                        Daftar akun
                                    </Link>
                                </div>
                            </>
                        )}

                        {authenticated && email_matches && (
                            <Button type="button" onClick={accept} disabled={busy}>
                                <ArrowRight aria-hidden="true" />
                                {busy ? "Memproses…" : "Terima undangan"}
                            </Button>
                        )}

                        {authenticated && !email_matches && (
                            <Alert variant="destructive">
                                <AlertDescription>
                                    Undangan ini ditujukan untuk {email}. Masuk dengan akun tersebut untuk menerimanya.
                                </AlertDescription>
                            </Alert>
                        )}
                    </CardContent>
                </Card>
            </main>
        </>
    );
}
