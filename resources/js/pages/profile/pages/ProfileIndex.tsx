import { useForm } from "@inertiajs/react";
import { route } from "ziggy-js";
import { Building2, CalendarDays, KeyRound, Mail, Save } from "lucide-react";
import type { FormEvent } from "react";
import { Panel, SchoolField, SchoolPage, type FieldSpec } from "@/components/common/SchoolShared";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import type { PasswordFormData, ProfileFormData, ProfilePageProps } from "@/types/profile/profile";

const PROFILE_FIELDS: (FieldSpec & { name: keyof ProfileFormData })[] = [
    { name: "name", label: "Nama lengkap", type: "text", required: true },
    { name: "email", label: "Email", type: "email", required: true },
];

const PASSWORD_FIELDS: { name: keyof PasswordFormData; label: string; autoComplete: string }[] = [
    { name: "current_password", label: "Kata sandi saat ini", autoComplete: "current-password" },
    { name: "password", label: "Kata sandi baru", autoComplete: "new-password" },
    { name: "password_confirmation", label: "Ulangi kata sandi baru", autoComplete: "new-password" },
];

function initialsOf(name: string): string {
    const words = name.trim().split(/\s+/).filter(Boolean).slice(0, 2);
    return words.map((word) => word[0]?.toUpperCase() ?? "").join("") || "U";
}

function formatDate(value: string | null): string | null {
    if (!value) return null;
    return new Intl.DateTimeFormat("id-ID", { dateStyle: "long" }).format(new Date(value));
}

export default function ProfileIndexPage({ profile, memberships, active_school_id }: ProfilePageProps) {
    const profileForm = useForm<ProfileFormData>({ name: profile.name, email: profile.email });
    const passwordForm = useForm<PasswordFormData>({
        current_password: "",
        password: "",
        password_confirmation: "",
    });

    const submitProfile = (event: FormEvent) => {
        event.preventDefault();
        profileForm.put(route("profile.update"), {
            preserveScroll: true,
            onSuccess: () => profileForm.setDefaults(),
        });
    };

    const submitPassword = (event: FormEvent) => {
        event.preventDefault();
        passwordForm.put(route("profile.password.update"), {
            preserveScroll: true,
            onFinish: () => passwordForm.reset(),
        });
    };

    const joinedAt = formatDate(profile.created_at);

    return (
        <SchoolPage title="Profil Saya" description="Data akun yang Anda pakai untuk masuk ke aplikasi.">
            <Panel>
                <div className="flex flex-wrap items-center gap-4">
                    <span
                        aria-hidden="true"
                        className="flex size-14 shrink-0 items-center justify-center rounded-full border border-brand-soft bg-brand-softer text-lg font-semibold text-primary"
                    >
                        {initialsOf(profile.name)}
                    </span>
                    <div className="min-w-0 flex-1 space-y-1">
                        <h2 className="truncate text-lg font-semibold text-secondary-foreground">{profile.name}</h2>
                        <div className="flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-muted-foreground">
                            <span className="inline-flex min-w-0 items-center gap-1.5">
                                <Mail className="size-3.5 shrink-0" />
                                <span className="truncate">{profile.email}</span>
                            </span>
                            {joinedAt && (
                                <span className="inline-flex items-center gap-1.5">
                                    <CalendarDays className="size-3.5 shrink-0" />
                                    Terdaftar sejak {joinedAt}
                                </span>
                            )}
                        </div>
                    </div>
                </div>
            </Panel>

            <div className="grid gap-5 lg:grid-cols-2">
                <Panel title="Data akun" description="Nama dan email yang tampil di aplikasi.">
                    <form onSubmit={submitProfile} className="space-y-4">
                        {PROFILE_FIELDS.map((field) => (
                            <SchoolField
                                key={field.name}
                                field={field}
                                value={profileForm.data[field.name]}
                                onChange={(value) => profileForm.setData(field.name, String(value))}
                                error={profileForm.errors[field.name]}
                            />
                        ))}
                        <div className="flex flex-wrap gap-2 border-t border-border pt-4">
                            <Button type="submit" disabled={profileForm.processing || !profileForm.isDirty}>
                                <Save />
                                {profileForm.processing ? "Menyimpan…" : "Simpan profil"}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                disabled={profileForm.processing || !profileForm.isDirty}
                                onClick={() => profileForm.reset()}
                            >
                                Batalkan
                            </Button>
                        </div>
                    </form>
                </Panel>

                <Panel title="Ganti kata sandi" description="Minimal 8 karakter, berisi huruf dan angka.">
                    <form onSubmit={submitPassword} className="space-y-4">
                        {PASSWORD_FIELDS.map((field) => {
                            const id = `password-${field.name}`;
                            const error = passwordForm.errors[field.name];
                            return (
                                <div key={field.name} className="space-y-1.5">
                                    <Label htmlFor={id}>{field.label}</Label>
                                    <Input
                                        id={id}
                                        type="password"
                                        autoComplete={field.autoComplete}
                                        value={passwordForm.data[field.name]}
                                        onChange={(event) => passwordForm.setData(field.name, event.target.value)}
                                        aria-invalid={error ? true : undefined}
                                        required
                                    />
                                    {error && <p className="text-xs text-destructive">{error}</p>}
                                </div>
                            );
                        })}
                        <div className="border-t border-border pt-4">
                            <Button type="submit" disabled={passwordForm.processing}>
                                <KeyRound />
                                {passwordForm.processing ? "Menyimpan…" : "Ganti kata sandi"}
                            </Button>
                        </div>
                    </form>
                </Panel>
            </div>

            <Panel title="Keanggotaan sekolah" description="Peran Anda di tiap sekolah diatur oleh administrator sekolah.">
                {memberships.length === 0 ? (
                    <p className="text-sm text-muted-foreground">Belum tergabung di sekolah mana pun.</p>
                ) : (
                    <ul className="divide-y divide-border">
                        {memberships.map((membership) => (
                            <li key={membership.school_id} className="flex flex-wrap items-center gap-3 py-3 first:pt-0 last:pb-0">
                                <Building2 className="size-4 shrink-0 text-muted-foreground" />
                                <span className="min-w-0 flex-1 truncate text-sm font-medium text-foreground">
                                    {membership.school_name}
                                </span>
                                {membership.school_id === active_school_id && (
                                    <Badge variant="success-outline">Sekolah aktif</Badge>
                                )}
                                <Badge variant="outline">{membership.role_label}</Badge>
                            </li>
                        ))}
                    </ul>
                )}
            </Panel>
        </SchoolPage>
    );
}
